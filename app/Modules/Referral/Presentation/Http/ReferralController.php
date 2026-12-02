<?php

declare(strict_types=1);

namespace App\Modules\Referral\Presentation\Http;

use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Referral\Application\UseCases\GetReferralPage;
use App\Modules\Referral\Domain\Contracts\ReferralRepository;
use App\Modules\Referral\Presentation\ViewData\ReferralPageData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ReferralController
{
    public function __construct(
        private readonly GetReferralPage $getReferralPage,
        private readonly ReferralRepository $referralRepository,
        private readonly ItemTooltipCollector $tooltipCollector,
    ) {}

    public function index(Request $request, ReferralPageData $viewData): View|JsonResponse
    {
        $stages = $this->referralRepository->getActiveStages();

        $shareItems = $stages
            ->map->rewardItem
            ->filter()
            ->unique('id');

        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy($shareItems));

        $page = $viewData->make($this->getReferralPage->handle($request->user()), $this->tooltipCollector->all());

        return $request->expectsJson() ? response()->json($page) : view('referral::index', compact('page'));
    }
}
