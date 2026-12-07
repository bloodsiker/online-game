<?php

declare(strict_types=1);

namespace App\Modules\HolidayGift\Presentation;

use App\Modules\HolidayGift\Application\HolidayGifts;
use App\Modules\HolidayGift\Infrastructure\HolidayGiftCampaign;
use App\Modules\HolidayGift\Infrastructure\HolidayGiftClaim;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final readonly class HolidayGiftController
{
    public function __construct(private HolidayGifts $gifts) {}

    public function point(Request $request, int $id, ItemTooltipCollector $tooltips): View
    {
        $point = Structure::query()->findOrFail($id);
        $this->gifts->checkPoint($point, $request->user());

        $campaigns = HolidayGiftCampaign::query()->availableAt($id)
            ->with(['options' => fn ($query) => $query->where('type', ShareItemType::HOLIDAY_GIFT)
                ->where('is_active', true)->whereHas('itemHasItems')])
            ->orderBy('ends_at')->get();
        $claims = HolidayGiftClaim::query()->where('user_id', $request->user()->id)
            ->with('item.itemInfo')
            ->whereIn('campaign_id', $campaigns->modelKeys())->get()->keyBy('campaign_id');

        $received = $claims->map(fn (HolidayGiftClaim $claim) => __('holiday_gifts.received', ['name' => $claim->gift_name]));
        $receivedItems = $claims->map(fn (HolidayGiftClaim $claim) => $claim->item?->itemInfo
            ?? $campaigns->find($claim->campaign_id)->options->first(fn (ShareItem $gift) => in_array($claim->gift_name, $gift->getTranslations('name'), true)));
        $options = $campaigns->reject(fn (HolidayGiftCampaign $campaign) => $received->has($campaign->id))
            ->flatMap(fn (HolidayGiftCampaign $campaign) => $campaign->options)
            ->concat($receivedItems->filter())->unique('id');
        $itemTooltipScript = $tooltips->collectFrom(new ShareItemTooltipStrategy($options))->renderScript();
        $receivedCards = $claims->map(fn (HolidayGiftClaim $claim) => $this->giftCard($receivedItems->get($claim->campaign_id), $claim->gift_name));
        $page = [
            'campaigns' => $campaigns->map(fn (HolidayGiftCampaign $campaign) => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'description' => $campaign->description,
                'received' => $received->get($campaign->id),
                'receivedGift' => $receivedCards->get($campaign->id),
                'opensAt' => __('holiday_gifts.opens_at', ['date' => $campaign->opens_at->format('d.m.Y H:i')]),
                'claimUrl' => route('holiday_gifts.claim', [$id, $campaign->id]),
                'options' => $received->has($campaign->id) ? [] : $campaign->options->map(fn (ShareItem $gift) => $this->giftCard($gift, $gift->name)),
            ]),
            'error' => $request->session()->get('errors')?->first() ?? '',
            'message' => $received->contains($request->session()->get('message')) ? null : $request->session()->get('message'),
            'labels' => __('holiday_gifts'),
        ];

        return view('holiday-gifts.point', compact('point', 'campaigns', 'claims', 'receivedCards', 'itemTooltipScript', 'page'));
    }

    public function claim(Request $request, int $id, int $campaign): JsonResponse|RedirectResponse
    {
        $validated = $request->validate(['gift' => ['required', 'integer', 'min:1']]);
        $claim = $this->gifts->claim($request->user(), Structure::query()->findOrFail($id), $campaign, (int) $validated['gift']);

        $message = __('holiday_gifts.received', ['name' => $claim->gift_name]);

        if ($request->expectsJson()) {
            $gift = $claim->item?->itemInfo ?? $claim->campaign->options()->where('type', ShareItemType::HOLIDAY_GIFT)
                ->get()->first(fn (ShareItem $gift) => in_array($claim->gift_name, $gift->getTranslations('name'), true));

            return response()->json(['message' => $message, 'gift' => $this->giftCard($gift, $claim->gift_name)]);
        }

        return redirect()->route('holiday_gifts.point', $id)->with('message', $message);
    }

    private function giftCard(?ShareItem $gift, string $name): array
    {
        return ['id' => $gift?->id, 'name' => $name, 'image' => $gift?->image ? asset($gift->image) : null];
    }

    public function open(Request $request, int $id, ItemTooltipCollector $tooltips): JsonResponse|RedirectResponse
    {
        $result = $this->gifts->open($request->user(), $id);

        if ($request->expectsJson()) {
            $rewards = ShareItem::query()->whereKey(array_column($result['items'], 'id'))->get();
            $result['itemTooltips'] = $tooltips->collectFrom(new ShareItemTooltipStrategy($rewards))->all();

            return response()->json($result);
        }

        return back()->with('message', $result['message']);
    }
}
