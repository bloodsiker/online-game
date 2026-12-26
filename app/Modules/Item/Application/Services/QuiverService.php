<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Item\Domain\Enums\ArrowConsumeStatus;
use App\Modules\Item\Domain\Services\ItemRequirementService;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerEquipment;
use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Колчан для стрельбы из лука: в надетом колчане лежат стрелы одного типа
 * (items.quiver_arrow_*), каждый выстрел расходует одну стрелу.
 */
class QuiverService
{
    public function __construct(
        private readonly BackpackService $backpackService,
        private readonly ItemRequirementService $requirementService,
        private readonly PremiumBonusService $premiumBonuses,
    ) {}

    /**
     * Перекладывает стрелы из рюкзака в надетый колчан (сколько поместится).
     * Стрелы другого типа, лежавшие в колчане, возвращаются в рюкзак.
     *
     * @return array{ok: bool, message: string, quiverItemId?: int, arrowCount?: int}
     */
    public function fill(User $user, int $arrowItemId): array
    {
        return DB::transaction(function () use ($user, $arrowItemId): array {
            $equipment = PlayerEquipment::query()->where('player_id', $user->player->id)->lockForUpdate()->first();
            $quiver = $equipment?->quiver !== null
                ? Item::query()->whereKey($equipment->quiver)->lockForUpdate()->first()
                : null;

            if ($quiver === null || $quiver->itemInfo->type !== ShareItemType::QUIVER) {
                return $this->fail(__('Сначала наденьте колчан.'));
            }

            $arrowStack = Backpack::query()
                ->where('user_id', $user->id)
                ->where('item_id', $arrowItemId)
                ->where('equipped', 0)
                ->lockForUpdate()
                ->first();
            $arrowInfo = $arrowStack?->item?->itemInfo;

            if ($arrowStack === null || $arrowInfo === null || $arrowInfo->type !== ShareItemType::ARROW) {
                return $this->fail(__('Стрелы не найдены в рюкзаке.'));
            }

            // Требования стрел (уровень) проверяются при закладке в колчан.
            $requirementError = $this->requirementService->check($user->player, $arrowInfo);
            if ($requirementError !== null) {
                return $this->fail($requirementError);
            }

            $replacingArrows = $quiver->quiver_arrow_share_item_id !== null
                && $quiver->quiver_arrow_share_item_id !== $arrowInfo->id
                && $quiver->quiver_arrow_count > 0;

            $loadedCount = $replacingArrows ? 0 : $quiver->quiver_arrow_count;
            $capacity = (int) ($quiver->itemInfo->quiver_capacity ?? 0);
            $amount = min($capacity - $loadedCount, (int) $arrowStack->count);

            if ($amount <= 0) {
                return $this->fail(__('Колчан уже полон.'));
            }

            if (! $this->backpackService->removeItem($user, $arrowItemId, $amount)) {
                return $this->fail(__('Не удалось взять стрелы из рюкзака.'));
            }

            $returned = 0;
            if ($replacingArrows) {
                $returned = $quiver->quiver_arrow_count;
                $this->backpackService->addItemByShareItem($user, $quiver->quiverArrow, $returned);
            }

            $quiver->quiver_arrow_share_item_id = $arrowInfo->id;
            $quiver->quiver_arrow_count = $loadedCount + $amount;
            $quiver->save();

            $message = sprintf(
                __('В колчан добавлено %d шт. «%s» (%d/%d).'),
                $amount,
                e($arrowInfo->name),
                $quiver->quiver_arrow_count,
                $capacity,
            );
            if ($returned > 0) {
                $message .= ' '.sprintf(__('Прежние стрелы (%d шт.) возвращены в рюкзак.'), $returned);
            }

            return [
                'ok' => true,
                'message' => $message,
                'quiverItemId' => (int) $quiver->id,
                'arrowCount' => $quiver->quiver_arrow_count,
            ];
        });
    }

    /**
     * Расходует одну стрелу из надетого колчана под выстрел.
     *
     * @return array{status: ArrowConsumeStatus, arrow: ?ShareItem}
     */
    public function consumeArrow(Player $player): array
    {
        return DB::transaction(function () use ($player): array {
            $equipment = PlayerEquipment::query()->where('player_id', $player->id)->lockForUpdate()->first();
            $quiver = $equipment?->quiver !== null
                ? Item::query()->whereKey($equipment->quiver)->lockForUpdate()->first()
                : null;

            if ($quiver === null || $quiver->itemInfo->type !== ShareItemType::QUIVER) {
                return ['status' => ArrowConsumeStatus::NO_QUIVER, 'arrow' => null];
            }

            $autoRefill = $quiver->quiver_arrow_count <= 1
                && $this->premiumBonuses->canAutoRefillQuiver((int) $player->user_id);
            if ($quiver->quiver_arrow_count === 0 && $autoRefill) {
                $this->refillEmptyQuiver($player, $quiver);
            }
            if ($quiver->quiver_arrow_count === 0) {
                return ['status' => ArrowConsumeStatus::EMPTY, 'arrow' => null];
            }

            $arrow = ShareItem::query()->with('stats')->find($quiver->quiver_arrow_share_item_id);
            $quiver->quiver_arrow_count--;
            if ($quiver->quiver_arrow_count === 0 && $autoRefill) {
                $this->refillEmptyQuiver($player, $quiver);
            }
            $quiver->save();

            return ['status' => ArrowConsumeStatus::CONSUMED, 'arrow' => $arrow];
        });
    }

    private function refillEmptyQuiver(Player $player, Item $quiver): void
    {
        $capacity = (int) $quiver->itemInfo->quiver_capacity;
        if ($capacity <= 0) {
            return;
        }

        $stacks = Backpack::query()
            ->where('user_id', $player->user_id)
            ->where('equipped', 0)
            ->where('count', '>', 0)
            ->whereHas('item.itemInfo', fn ($query) => $query->where('type', ShareItemType::ARROW->value))
            ->with('item.itemInfo.requirements.skill')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->sortByDesc(fn (Backpack $stack) => $stack->item->itemInfo->id === $quiver->quiver_arrow_share_item_id);

        $selectedArrowId = null;
        foreach ($stacks as $stack) {
            $arrow = $stack->item->itemInfo;
            if ($selectedArrowId === null && $this->requirementService->check($player, $arrow) !== null) {
                continue;
            }
            if ($selectedArrowId !== null && $selectedArrowId !== $arrow->id) {
                continue;
            }

            $amount = min($capacity - $quiver->quiver_arrow_count, (int) $stack->count);
            if (! $this->backpackService->removeItem($player->user, (int) $stack->item_id, $amount)) {
                continue;
            }

            $selectedArrowId = $arrow->id;
            $quiver->quiver_arrow_share_item_id = $selectedArrowId;
            $quiver->quiver_arrow_count += $amount;
            if ($quiver->quiver_arrow_count === $capacity) {
                break;
            }
        }
    }

    /** @return array{ok: bool, message: string} */
    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }
}
