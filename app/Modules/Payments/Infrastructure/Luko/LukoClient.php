<?php

declare(strict_types=1);

namespace App\Modules\Payments\Infrastructure\Luko;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Клиент LUKO.cash (https://docs.luko.cash): заголовок X-Luko-Key (публичный ключ) и
 * X-Luko-Signature = HMAC-SHA256(secretKey, rawBody) в hex; для GET тело пустое.
 * Вебхук подписан тем же способом, поэтому перед начислением счёт перепроверяется через API.
 */
final class LukoClient
{
    private const RATE_CACHE = 'payments:luko:usd_rub';

    public function isConfigured(): bool
    {
        return filled(config('services.luko.public_key')) && filled(config('services.luko.secret_key'));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{payment_id: string, pay_url: string}
     */
    public function createInvoice(array $payload, string $idempotencyKey): array
    {
        $body = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        $response = $this->send('POST', '/invoices', $body, ['Idempotency-Key' => $idempotencyKey]);
        $paymentId = $response->json('payment_id');
        $payUrl = $response->json('pay_url');
        if (! $response->successful() || $response->json('ok') !== true || ! is_string($paymentId) || ! is_string($payUrl) || ! str_starts_with($payUrl, 'https://')) {
            throw new RuntimeException('LUKO invoice error: HTTP '.$response->status().' '.mb_substr($response->body(), 0, 500));
        }

        return ['payment_id' => $paymentId, 'pay_url' => $payUrl];
    }

    /** @return array<string, mixed>|null */
    public function invoice(string $paymentId): ?array
    {
        $response = $this->send('GET', '/invoices/'.rawurlencode($paymentId));
        if ($response->status() === 404) {
            return null;
        }
        $data = $response->json();
        if (! $response->successful() || ! is_array($data) || ($data['payment_id'] ?? null) !== $paymentId) {
            throw new RuntimeException('LUKO status error: HTTP '.$response->status().' '.mb_substr($response->body(), 0, 500));
        }

        return $data;
    }

    /** Живой курс рублей за 1 USD из /limits; кешируется на 10 минут, при сбое — запасной из конфига. */
    public function usdToRub(): float
    {
        $rate = Cache::get(self::RATE_CACHE);
        if ($rate === null && $this->isConfigured()) {
            $rate = false;
            try {
                $response = $this->send('GET', '/limits', timeout: 5);
                $value = $response->json('usd_rub_rate');
                if ($response->successful() && is_numeric($value) && (float) $value > 1) {
                    $rate = round((float) $value, 4);
                }
            } catch (Throwable $e) {
                Log::warning('LUKO: не удалось получить курс USD/RUB', ['error' => $e->getMessage()]);
            }
            // Неудачу кешируем на минуту, чтобы недоступный API не тормозил каждую страницу.
            Cache::put(self::RATE_CACHE, $rate, $rate === false ? 60 : 600);
        }

        return is_numeric($rate) && (float) $rate > 0 ? (float) $rate : (float) config('services.luko.rub_per_usd', 95);
    }

    public function verifySignature(string $body, ?string $signature): bool
    {
        $secret = (string) config('services.luko.secret_key');

        return $secret !== '' && is_string($signature) && $signature !== ''
            && hash_equals(hash_hmac('sha256', $body, $secret), strtolower(trim($signature)));
    }

    /** @param  array<string, string>  $headers */
    private function send(string $method, string $path, string $body = '', array $headers = [], int $timeout = 15): Response
    {
        $key = (string) config('services.luko.public_key');
        $signature = hash_hmac('sha256', $body, (string) config('services.luko.secret_key'));
        $request = Http::timeout($timeout)->acceptJson()->withHeaders($headers + [
            // В документации встречаются обе пары заголовков — передаём обе.
            'X-Luko-Key' => $key, 'X-Luko-Signature' => $signature,
            'X-API-Key' => $key, 'X-Signature' => $signature,
        ]);
        $url = rtrim((string) config('services.luko.base_url'), '/').$path;

        return $method === 'POST'
            ? $request->withBody($body, 'application/json')->post($url)
            : $request->get($url);
    }
}
