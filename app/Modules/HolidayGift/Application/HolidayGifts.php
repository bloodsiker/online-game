<?php

declare(strict_types=1);

namespace App\Modules\HolidayGift\Application;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\HolidayGift\Infrastructure\HolidayGiftCampaign;
use App\Modules\HolidayGift\Infrastructure\HolidayGiftClaim;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class HolidayGifts
{
    public function __construct(private BackpackService $backpack, private ChatService $chat) {}

    public function checkPoint(Structure $point, User $user): void
    {
        abort_unless($point->isHolidayGiftPoint() && $point->is_active, 404);
        $locationId = (int) $user->location_id;
        $npcLocationId = $point->npc_id !== null ? (int) $point->npc?->location_id : 0;
        abort_unless($locationId > 0 && ($locationId === (int) $point->location_id || $locationId === $npcLocationId), 403);
    }

    public function claim(User $actor, Structure $point, int $campaignId, int $optionId): HolidayGiftClaim
    {
        return DB::transaction(function () use ($actor, $point, $campaignId, $optionId): HolidayGiftClaim {
            $user = User::query()->lockForUpdate()->findOrFail($actor->id);
            $this->checkPoint($point->fresh(), $user);
            $campaign = HolidayGiftCampaign::query()->availableAt($point->id)->whereKey($campaignId)->sharedLock()->first();
            $this->require($campaign !== null, __('holiday_gifts.unavailable'));
            $received = HolidayGiftClaim::query()->where('campaign_id', $campaignId)->where('user_id', $user->id)->first();
            if ($received !== null) {
                return $received;
            }

            $gift = $campaign->options()->whereKey($optionId)->where('type', ShareItemType::HOLIDAY_GIFT)->where('is_active', true)->first();
            $this->require($gift !== null && ! $gift->is_stackable && $gift->itemHasItems()->exists(), __('holiday_gifts.unavailable'));
            $this->require(! $gift->is_weight || $this->backpack->getCountableItemsCount($user) < $user->getBagCount(), __('holiday_gifts.bag_full'));
            $entry = $this->backpack->addItemByShareItem($user, $gift);

            return HolidayGiftClaim::create([
                'campaign_id' => $campaignId,
                'user_id' => $user->id,
                'structure_id' => $point->id,
                'item_id' => $entry->item_id,
                'gift_name' => $gift->name,
                'claimed_at' => now(),
            ]);
        }, attempts: 3);
    }

    /** @return array{message: string, itemsLabel: string, items: list<array{id: int, name: string, image: string|null, count: int}>} */
    public function open(User $actor, int $itemId): array
    {
        return DB::transaction(function () use ($actor, $itemId): array {
            $user = User::query()->lockForUpdate()->findOrFail($actor->id);
            $entry = Backpack::query()->where('user_id', $user->id)->where('equipped', 0)
                ->where('item_id', $itemId)->with('item.itemInfo.itemHasItems')->lockForUpdate()->first();
            abort_unless($entry?->item?->itemInfo?->type === ShareItemType::HOLIDAY_GIFT, 404);

            $claim = HolidayGiftClaim::query()->where('item_id', $itemId)->where('user_id', $user->id)->lockForUpdate()->first();
            $this->require($claim !== null && $claim->opened_at === null, __('holiday_gifts.unavailable'));
            $campaign = HolidayGiftCampaign::query()->whereKey($claim->campaign_id)->sharedLock()->firstOrFail();
            $this->require($campaign->opens_at->lte(now()), __('holiday_gifts.opens_at', ['date' => $campaign->opens_at->format('d.m.Y H:i')]));

            $contents = $entry->item->itemInfo->itemHasItems;
            $this->require($contents->isNotEmpty() && ! $contents->contains('type', ShareItemType::HOLIDAY_GIFT), __('holiday_gifts.unavailable'));
            $extraSlots = -(int) $entry->item->itemInfo->is_weight;
            foreach ($contents as $reward) {
                if (! $reward->is_weight) {
                    continue;
                }
                $extraSlots += $reward->is_stackable
                    ? (int) ($this->backpack->getItem($user, $reward) === null)
                    : max(1, (int) $reward->pivot->min_count);
            }
            $this->require($extraSlots <= 0 || $this->backpack->getCountableItemsCount($user) + $extraSlots <= $user->getBagCount(), __('holiday_gifts.bag_full'));

            $lines = [];
            $items = [];
            $shortcodes = [];
            $claim->update(['opened_at' => now()]);
            $entry->item->delete();
            foreach ($contents as $reward) {
                $count = max(1, (int) $reward->pivot->min_count);
                $this->backpack->giveItemsByShareItem($user, $reward, $count);
                $lines[] = $reward->name.' ×'.$count;
                $items[] = [
                    'id' => $reward->id,
                    'name' => $reward->name,
                    'image' => $reward->image ? asset($reward->image) : null,
                    'count' => $count,
                ];
                $shortcodes[] = '[[share_item_'.$reward->id.']] ×'.$count;
            }

            $this->chat->sendLootToUser($user, new LocalizedChatMessage('chat.holiday_gift_opened', ['contents' => implode(', ', $shortcodes)]));

            return [
                'message' => __('holiday_gifts.opened', ['contents' => implode(', ', $lines)]),
                'itemsLabel' => __('holiday_gifts.contents'),
                'items' => $items,
            ];
        }, attempts: 3);
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['gift' => $message]);
        }
    }
}
