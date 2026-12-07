<?php

declare(strict_types=1);

namespace App\Modules\HolidayGift\Presentation;

use App\Modules\HolidayGift\Infrastructure\HolidayGiftCampaign;
use App\Modules\HolidayGift\Infrastructure\HolidayGiftClaim;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class AdminHolidayGiftController
{
    public function page(?HolidayGiftCampaign $campaign = null): View
    {
        $campaigns = HolidayGiftCampaign::query()->latest('id')->get();
        $options = collect();
        $points = collect();
        $claims = null;
        if ($campaign !== null && $campaign->exists) {
            $campaign->load(['options', 'points']);
            $options = $campaign->options->modelKeys();
            $points = $campaign->points->modelKeys();
            $claims = HolidayGiftClaim::query()->where('campaign_id', $campaign->id)
                ->with('user')->latest('id')->paginate(25);
        }

        return view('admin.holiday-gifts', [
            'campaign' => $campaign?->exists ? $campaign : null,
            'campaigns' => $campaigns,
            'options' => $options,
            'points' => $points,
            'claims' => $claims,
            'gifts' => ShareItem::query()->where('type', ShareItemType::HOLIDAY_GIFT)->orderBy('id')->get(),
            'structures' => Structure::query()->where('type', Structure::TYPE_HOLIDAY_GIFTS)->with(['location', 'npc'])->orderBy('id')->get(),
        ]);
    }

    public function save(Request $request, ?HolidayGiftCampaign $campaign = null): RedirectResponse
    {
        $enabled = $request->boolean('enabled');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:8000'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'opens_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'options' => [Rule::requiredIf($enabled), 'array', 'max:50'],
            'options.*' => ['integer', 'distinct', Rule::exists('share_items', 'id')->where('type', ShareItemType::HOLIDAY_GIFT->value)],
            'points' => [Rule::requiredIf($enabled), 'array', 'max:50'],
            'points.*' => ['integer', 'distinct', Rule::exists('structures', 'id')->where('type', Structure::TYPE_HOLIDAY_GIFTS)],
        ]);

        $saved = DB::transaction(function () use ($campaign, $data, $enabled): HolidayGiftCampaign {
            $saved = $campaign?->exists
                ? HolidayGiftCampaign::query()->lockForUpdate()->findOrFail($campaign->id)
                : new HolidayGiftCampaign;
            $saved->fill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'opens_at' => $data['opens_at'],
                'enabled' => $enabled,
            ])->save();
            $saved->options()->sync($data['options'] ?? []);
            $saved->points()->sync($data['points'] ?? []);

            return $saved;
        }, attempts: 3);

        return redirect()->route('admin.holiday_gifts.edit', $saved)->with('success', 'Праздник сохранён.');
    }
}
