<?php

declare(strict_types=1);

namespace App\Modules\Payments\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Application\Services\LukoCheckout;
use App\Modules\Payments\Infrastructure\Luko\LukoClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

final class LukoWebhookController extends Controller
{
    public function __invoke(Request $request, LukoClient $client, LukoCheckout $checkout): JsonResponse
    {
        $body = $request->getContent();
        if (! $client->verifySignature($body, $request->header('X-Luko-Signature'))) {
            Log::warning('LUKO: неверная подпись вебхука', ['ip' => $request->ip()]);

            return response()->json(['ok' => false], 401);
        }
        $data = json_decode($body, true);
        if (! is_array($data)) {
            return response()->json(['ok' => true]);
        }

        try {
            $checkout->handleWebhook($data);
        } catch (Throwable $e) {
            // 5xx — LUKO повторит уведомление (1 мин → 5 мин → 15 мин → 1 час → 6 часов).
            Log::error('LUKO: ошибка обработки вебхука', ['error' => $e->getMessage(), 'payment_id' => $data['payment_id'] ?? null]);

            return response()->json(['ok' => false], 503);
        }

        return response()->json(['ok' => true]);
    }
}
