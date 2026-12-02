<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\ViewData;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ClanStructureResponse
{
    public static function page(Request $request, string $template, array $data, array $state = []): View|JsonResponse
    {
        $page = app(ClanStructurePageData::class)->make($template, $data, $state);

        return $request->expectsJson()
            ? response()->json($page)->header('Cache-Control', 'private, no-store')
            : view($template, $data + ['page' => $page]);
    }

    public static function action(Request $request, RedirectResponse $redirect): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['nextUrl' => $redirect->getTargetUrl()])->header('Cache-Control', 'private, no-store')
            : $redirect;
    }
}
