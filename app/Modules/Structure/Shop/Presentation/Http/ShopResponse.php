<?php

declare(strict_types=1);

namespace App\Modules\Structure\Shop\Presentation\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ShopResponse
{
    public static function page(Request $request, string $view, array $payload, array $viewData = []): View|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json($payload)->header('Cache-Control', 'private, no-store')
            : view($view, ['shopPage' => $payload] + $viewData);
    }

    public static function action(bool $ok = true, string $message = ''): JsonResponse
    {
        return response()->json(['ok' => $ok, 'message' => $message], $ok ? 200 : 422);
    }
}
