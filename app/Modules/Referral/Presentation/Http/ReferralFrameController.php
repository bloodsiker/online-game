<?php

declare(strict_types=1);

namespace App\Modules\Referral\Presentation\Http;

use App\Modules\Referral\Application\UseCases\GetReferralFrame;
use App\Modules\Referral\Presentation\ViewData\ReferralPageData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ReferralFrameController
{
    public function __construct(private readonly GetReferralFrame $getReferralFrame) {}

    public function index(Request $request, ReferralPageData $viewData): View|JsonResponse
    {
        $page = $viewData->make($this->getReferralFrame->handle($request->user()));

        return $request->expectsJson() ? response()->json($page) : view('referral::frame', compact('page'));
    }
}
