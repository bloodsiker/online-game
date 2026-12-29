<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Services;

use App\Modules\Payments\Domain\Enums\PaymentProvider;
use App\Modules\Payments\Infrastructure\Heleket\HeleketClient;
use App\Modules\Payments\Infrastructure\Persistence\Models\PaymentOrder;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

final class HeleketCheckout
{
    private const PAID = ['paid', 'paid_over'];

    private const CLOSED = ['cancel', 'fail', 'system_fail'];

    public function __construct(
        private readonly HeleketClient $client,
        private readonly PaymentOrderService $orders,
    ) {}

    public function paymentUrl(PaymentOrder $order): string
    {
        $order = $this->orders->reserveCheckout($order, PaymentProvider::HELEKET);
        if ($order->payment_url !== null) {
            return $order->payment_url;
        }

        try {
            $invoice = $this->client->createInvoice([
                'amount' => number_format($order->amount_minor / 100, 2, '.', ''),
                'currency' => $order->currency,
                'order_id' => $order->public_id,
                'url_return' => route('payments.orders.show', $order->public_id),
                'url_success' => route('payments.orders.show', $order->public_id),
                'url_callback' => route('payments.heleket.webhook'),
                'is_payment_multiple' => false,
                'lifetime' => (int) config('services.heleket.lifetime', 3600),
                'additional_data' => 'user:'.$order->user_id,
            ]);
        } catch (Throwable $e) {
            Log::error('Heleket: не удалось создать счёт', ['order' => $order->public_id, 'error' => $e->getMessage()]);
            throw ValidationException::withMessages(['order' => __('payments.provider_error')]);
        }

        return $this->orders->recordCheckout($order, $invoice['uuid'] ?? null, (string) $invoice['url']);
    }

    /** @param  array<string, mixed>  $data */
    public function handleWebhook(array $data): void
    {
        if (($data['type'] ?? null) !== 'payment' || ! is_string($data['order_id'] ?? null)) {
            return;
        }
        $order = PaymentOrder::query()->where('public_id', $data['order_id'])->where('provider', PaymentProvider::HELEKET->value)->first();
        if (! $order) {
            Log::warning('Heleket: вебхук для неизвестного ордера', ['order_id' => $data['order_id']]);

            return;
        }
        if ($order->provider_payment_id && isset($data['uuid']) && $data['uuid'] !== $order->provider_payment_id) {
            Log::warning('Heleket: uuid счёта не совпадает', ['order' => $order->public_id, 'uuid' => $data['uuid']]);

            return;
        }

        if ($order->provider_payment_id === null && $order->checkout_started_at !== null && is_string($data['uuid'] ?? null)) {
            $order = $this->orders->recoverCheckout(PaymentProvider::HELEKET, $order->public_id, $data['uuid']);
            if ($order === null) {
                return;
            }
        }

        $status = (string) ($data['status'] ?? '');
        $tx = isset($data['txid']) ? ' tx '.$data['txid'] : '';
        $paidInfo = 'Heleket: '.$status.', '.($data['payment_amount'] ?? '?').' '.($data['payer_currency'] ?? '').$tx;

        if (in_array($status, self::PAID, true)) {
            // Сумма счёта фиксирована при создании — сверяем, что вебхук относится именно к ней.
            $invoiceMinor = (int) round(((float) ($data['amount'] ?? 0)) * 100);
            if (($data['currency'] ?? null) !== $order->currency || $invoiceMinor < $order->amount_minor) {
                Log::warning('Heleket: сумма/валюта не совпадает', ['order' => $order->public_id, 'data' => $data]);
                $this->orders->trackProviderStatus($order->public_id, 'amount_mismatch', $paidInfo);

                return;
            }
            $this->orders->confirmByProvider($order->public_id, $status, $paidInfo);

            return;
        }
        if (in_array($status, self::CLOSED, true)) {
            $this->orders->cancelByProvider($order->public_id, $status, __('payments.provider_closed'));

            return;
        }
        $this->orders->trackProviderStatus($order->public_id, $status, $status === 'wrong_amount' ? $paidInfo : null);
    }
}
