<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Services;

use App\Modules\Payments\Domain\Enums\PaymentOrderStatus;
use App\Modules\Payments\Domain\Enums\PaymentProvider;
use App\Modules\Payments\Infrastructure\Luko\LukoClient;
use App\Modules\Payments\Infrastructure\Persistence\Models\PaymentOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

final class LukoCheckout
{
    public function __construct(
        private readonly LukoClient $client,
        private readonly PaymentOrderService $orders,
    ) {}

    /** Сумма списания в копейках по курсу LUKO (ордер хранит сумму в USD-центах). */
    public static function chargeMinor(PaymentOrder $order, ?float $rate = null): int
    {
        return (int) round($order->amount_minor * ($rate ?? app(LukoClient::class)->usdToRub()));
    }

    public function paymentUrl(PaymentOrder $order): string
    {
        if ($order->payment_url === null) {
            $rate = $this->client->usdToRub();
            $order = $this->orders->reserveCheckout($order, PaymentProvider::LUKO, [
                'charge_amount_minor' => self::chargeMinor($order, $rate),
                'charge_currency' => 'RUB',
                'charge_rate' => $rate,
            ]);
        } else {
            $order = $this->orders->reserveCheckout($order, PaymentProvider::LUKO);
        }
        if ($order->payment_url !== null) {
            return $order->payment_url;
        }

        $returnUrl = route('payments.orders.show', $order->public_id);
        try {
            $invoice = $this->client->createInvoice([
                'order_id' => $order->public_id,
                'amount' => round($order->charge_amount_minor / 100, 2),
                'currency' => 'RUB',
                'buyer_contact' => $this->buyerContact((int) $order->user_id),
                'purpose' => __('payments.mono_destination', ['diamonds' => $order->diamonds]),
                'success_url' => $returnUrl,
                'fail_url' => $returnUrl,
                'lifetime_sec' => max(900, (int) config('services.luko.lifetime', 3600)),
                'locale' => app()->getLocale() === 'ru' ? 'ru' : 'en',
                'metadata' => ['order' => $order->public_id],
            ], $order->public_id);
        } catch (Throwable $e) {
            Log::error('LUKO: не удалось создать счёт', ['order' => $order->public_id, 'error' => $e->getMessage()]);
            throw ValidationException::withMessages(['order' => __('payments.provider_error')]);
        }

        return $this->orders->recordCheckout($order, $invoice['payment_id'], $invoice['pay_url']);
    }

    /**
     * Подпись вебхука уже проверена. Данным уведомления не доверяем — статус и сумму
     * берём из API LUKO по payment_id.
     *
     * @param  array<string, mixed>  $data
     */
    public function handleWebhook(array $data): void
    {
        $paymentId = $data['payment_id'] ?? null;
        if (($data['event'] ?? null) === 'webhook.test' || ! is_string($paymentId) || trim($paymentId) === '') {
            return;
        }
        $info = $this->client->invoice($paymentId);
        if ($info === null) {
            Log::warning('LUKO: счёт не найден в API', ['payment_id' => $paymentId]);

            return;
        }
        $order = PaymentOrder::query()->where('provider', PaymentProvider::LUKO->value)->where('provider_payment_id', $paymentId)->first();
        if (! $order && is_string($info['order_id'] ?? null)) {
            $order = $this->orders->recoverCheckout(PaymentProvider::LUKO, $info['order_id'], $paymentId);
        }
        if (! $order) {
            Log::warning('LUKO: вебхук для неизвестного счёта', ['payment_id' => $paymentId]);

            return;
        }
        if (($info['order_id'] ?? null) !== $order->public_id) {
            Log::warning('LUKO: order_id не совпадает', ['order' => $order->public_id, 'info_order' => $info['order_id'] ?? null]);

            return;
        }

        $status = strtolower((string) ($info['status'] ?? ''));
        $paidMinor = (int) round(((float) ($info['amount'] ?? 0)) * 100);
        $note = sprintf('LUKO: %s, %s RUB (%s)', $status, number_format($paidMinor / 100, 2, '.', ' '), (string) ($info['method'] ?? '?'));

        if ($status === 'paid') {
            if ($paidMinor < (int) $order->charge_amount_minor) {
                Log::warning('LUKO: сумма не совпадает', ['order' => $order->public_id, 'info' => $info]);
                $this->orders->trackProviderStatus($order->public_id, 'amount_mismatch', $note);

                return;
            }
            $this->orders->confirmByProvider($order->public_id, $status, $note);

            return;
        }
        if ($order->status !== PaymentOrderStatus::PENDING) {
            if (str_contains($status, 'refund')) {
                Log::warning('LUKO: возврат по оплаченному ордеру', ['order' => $order->public_id, 'info' => $info]);
                $this->orders->trackProviderStatus($order->public_id, mb_substr($status, 0, 32), $note);
            }

            return;
        }
        if (in_array($status, ['failed', 'cancelled', 'canceled', 'expired'], true)) {
            $this->orders->cancelByProvider($order->public_id, $status, __('payments.provider_closed_luko'));

            return;
        }
        $this->orders->trackProviderStatus($order->public_id, $status !== '' ? mb_substr($status, 0, 32) : 'unknown', $note);
    }

    /** LUKO требует контакт покупателя (от 5 символов): email игрока, иначе служебный адрес по ID. */
    private function buyerContact(int $userId): string
    {
        $email = DB::getSchemaBuilder()->hasColumn('users', 'email')
            ? DB::table('users')->where('id', $userId)->value('email') : null;
        if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        return 'player'.$userId.'@'.(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'eternum-rpg.com');
    }
}
