<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Services;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Notification\Application\Services\PlayerNotificationService;
use App\Modules\Payments\Domain\Enums\PaymentOrderStatus;
use App\Modules\Payments\Domain\Enums\PaymentProvider;
use App\Modules\Payments\Domain\Events\PaymentOrderCreated;
use App\Modules\Payments\Infrastructure\Heleket\HeleketClient;
use App\Modules\Payments\Infrastructure\Luko\LukoClient;
use App\Modules\Payments\Infrastructure\Monobank\MonobankClient;
use App\Modules\Payments\Infrastructure\Persistence\Models\PaymentOrder;
use App\Modules\Payments\Infrastructure\Trybit\TrybitClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PaymentOrderService
{
    public function __construct(
        private readonly PlayerNotificationService $notifications,
        private readonly HeleketClient $heleket,
        private readonly MonobankClient $monobank,
        private readonly TrybitClient $trybit,
        private readonly LukoClient $luko,
    ) {}

    /** Онлайн-провайдер по умолчанию; игрок может сменить его на странице ордера до создания счёта. */
    public function defaultProvider(): PaymentProvider
    {
        $online = $this->onlineProviders();
        foreach ([PaymentProvider::HELEKET, PaymentProvider::MONOBANK, PaymentProvider::TRYBIT, PaymentProvider::LUKO] as $provider) {
            if (in_array($provider, $online, true)) {
                return $provider;
            }
        }

        return PaymentProvider::MANUAL;
    }

    /** Подключён (есть ключи в env) и не выключен в админке. @return list<PaymentProvider> */
    public function onlineProviders(): array
    {
        $disabled = $this->disabledProviders();

        return array_values(array_filter(
            PaymentProvider::online(),
            fn (PaymentProvider $provider): bool => $this->isConfigured($provider) && ! in_array($provider, $disabled, true),
        ));
    }

    public function isConfigured(PaymentProvider $provider): bool
    {
        return match ($provider) {
            PaymentProvider::HELEKET => $this->heleket->isConfigured(),
            PaymentProvider::TRYBIT => $this->trybit->isConfigured(),
            PaymentProvider::MONOBANK => $this->monobank->isConfigured(),
            PaymentProvider::LUKO => $this->luko->isConfigured(),
            PaymentProvider::MANUAL => false,
        };
    }

    /** Провайдеры, выключенные в админке. @return list<PaymentProvider> */
    public function disabledProviders(): array
    {
        $raw = DB::table('payment_settings')->where('id', 1)->value('disabled_providers');
        $list = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($list)
            ? array_values(array_filter(array_map(fn (mixed $code): ?PaymentProvider => is_string($code) ? PaymentProvider::tryFrom($code) : null, $list), fn (?PaymentProvider $provider): bool => $provider?->isOnline() ?? false))
            : [];
    }

    /** @param  list<PaymentProvider>  $disabled */
    public function setDisabledProviders(array $disabled): void
    {
        DB::table('payment_settings')->where('id', 1)->update([
            'disabled_providers' => json_encode(array_values(array_unique(array_map(fn (PaymentProvider $provider): string => $provider->value, $disabled)))),
            'updated_at' => now(),
        ]);
    }

    /** Провайдеры вкладки страницы пополнения (usdt|uah|rub), доступные сейчас. @return list<PaymentProvider> */
    public function providersFor(string $currency): array
    {
        $online = $this->onlineProviders();

        return array_values(array_filter(PaymentProvider::forCurrency($currency), fn (PaymentProvider $provider): bool => in_array($provider, $online, true)));
    }

    /** Сменить способ оплаты можно, пока счёт у провайдера ещё не выставлен. */
    public function switchProvider(PaymentOrder $order, PaymentProvider $provider): PaymentOrder
    {
        if ($order->provider === $provider) {
            return $order;
        }
        if (! in_array($provider, $this->onlineProviders(), true)) {
            throw ValidationException::withMessages(['order' => __('payments.provider_error')]);
        }
        $switched = PaymentOrder::query()->whereKey($order->id)->where('status', PaymentOrderStatus::PENDING)
            ->whereNull('payment_url')->whereNull('provider_payment_id')->whereNull('checkout_started_at')->update(['provider' => $provider->value, 'updated_at' => now()]);
        if ($switched === 0) {
            throw ValidationException::withMessages(['order' => __('payments.provider_locked')]);
        }

        return $order->refresh();
    }

    public function reserveCheckout(PaymentOrder $order, PaymentProvider $provider, array $charge = []): PaymentOrder
    {
        return DB::transaction(function () use ($order, $provider, $charge): PaymentOrder {
            $current = PaymentOrder::query()->lockForUpdate()->findOrFail($order->id);
            $this->assertPending($current);
            if ($current->provider !== $provider) {
                throw ValidationException::withMessages(['order' => __('payments.provider_locked')]);
            }

            if ($current->payment_url !== null) {
                return $current;
            }

            if ($current->checkout_started_at !== null || $current->provider_payment_id !== null) {
                throw ValidationException::withMessages(['order' => __('payments.checkout_pending')]);
            }

            if (! in_array($provider, $this->onlineProviders(), true)) {
                throw ValidationException::withMessages(['order' => __('payments.provider_error')]);
            }

            // Persist the attempt before contacting the provider. A lost response must
            // never authorize another invoice for this order.
            $current->update(['checkout_started_at' => now(), ...$charge]);

            return $current;
        }, attempts: 3);
    }

    public function recordCheckout(PaymentOrder $order, ?string $invoiceId, string $url): string
    {
        $current = DB::transaction(function () use ($order, $invoiceId, $url): PaymentOrder {
            $current = PaymentOrder::query()->lockForUpdate()->findOrFail($order->id);
            if ($current->provider !== $order->provider
                || ($invoiceId !== null && $current->provider_payment_id !== null && $current->provider_payment_id !== $invoiceId)) {
                throw ValidationException::withMessages(['order' => __('payments.provider_locked')]);
            }
            $current->update([
                'provider_payment_id' => $invoiceId ?? $current->provider_payment_id,
                'payment_url' => $url,
            ]);

            return $current;
        }, attempts: 3);

        $this->assertPending($current);

        return $url;
    }

    public function recoverCheckout(PaymentProvider $provider, string $reference, string $invoiceId): ?PaymentOrder
    {
        if (! Str::isUuid($reference)) {
            return null;
        }

        return DB::transaction(function () use ($provider, $reference, $invoiceId): ?PaymentOrder {
            $order = PaymentOrder::query()->where('provider', $provider->value)->where('public_id', $reference)
                ->whereNotNull('checkout_started_at')->lockForUpdate()->first();
            if ($order === null || ($order->provider_payment_id !== null && $order->provider_payment_id !== $invoiceId)) {
                return null;
            }
            if ($order->provider_payment_id === null) {
                $order->update(['provider_payment_id' => $invoiceId]);
            }

            return $order;
        }, attempts: 3);
    }

    public function create(int $userId, int $diamonds, string $requestId, ?string $currency = null): PaymentOrder
    {
        if ($diamonds < 1 || $diamonds > 30000 || ! Str::isUuid($requestId)) {
            throw ValidationException::withMessages(['diamonds' => __('payments.invalid_quantity')]);
        }
        $provider = $currency === null ? $this->defaultProvider() : ($this->providersFor($currency)[0] ?? null);
        if ($provider === null) {
            throw ValidationException::withMessages(['diamonds' => __('payments.provider_unavailable')]);
        }

        return DB::transaction(function () use ($userId, $diamonds, $requestId, $provider): PaymentOrder {
            abort_unless(DB::table('users')->where('id', $userId)->lockForUpdate()->first(), 404);
            $existing = PaymentOrder::query()->where('user_id', $userId)->where('request_id', $requestId)->first();
            if ($existing) {
                return $existing;
            }
            $settings = DB::table('payment_settings')->where('id', 1)->sharedLock()->first();
            if (! $settings || ! $settings->is_enabled || $settings->diamond_price_minor < 1 || ($settings->currency ?? null) !== 'USD') {
                throw ValidationException::withMessages(['diamonds' => __('payments.disabled')]);
            }
            $amount = $diamonds * (int) $settings->diamond_price_minor;
            if ($amount < $settings->minimum_amount_minor) {
                throw ValidationException::withMessages(['diamonds' => __('payments.minimum', ['amount' => number_format($settings->minimum_amount_minor / 100, 2, '.', ' ')])]);
            }
            if (PaymentOrder::query()->where('user_id', $userId)->where('status', PaymentOrderStatus::PENDING)->count() >= 5) {
                throw ValidationException::withMessages(['diamonds' => __('payments.too_many_pending')]);
            }
            $order = PaymentOrder::create([
                'public_id' => (string) Str::uuid(), 'user_id' => $userId, 'request_id' => $requestId,
                'status' => PaymentOrderStatus::PENDING, 'provider' => $provider, 'currency' => $settings->currency,
                'amount_minor' => $amount, 'diamond_price_minor' => $settings->diamond_price_minor, 'diamonds' => $diamonds,
            ]);
            $this->event($order, $userId, null, PaymentOrderStatus::PENDING);
            PaymentOrderCreated::dispatch($order);

            return $order;
        });
    }

    public function confirm(string $publicId, int $adminId, ?string $note = null): PaymentOrder
    {
        $this->assertAdmin($adminId);

        return $this->credit($publicId, $adminId, $note, [PaymentOrderStatus::PENDING]);
    }

    /**
     * Оплата подтверждена платёжной системой (вебхук). Ордер, отменённый игроком, но всё-таки
     * оплаченный, тоже зачисляется — деньги получены. Отклонённый администратором — нет.
     */
    public function confirmByProvider(string $publicId, string $providerStatus, ?string $note = null): PaymentOrder
    {
        return $this->credit($publicId, null, $note, [PaymentOrderStatus::PENDING, PaymentOrderStatus::CANCELLED], $providerStatus);
    }

    /** Счёт просрочен/отменён на стороне платёжной системы — закрываем ожидающий ордер. */
    public function cancelByProvider(string $publicId, string $providerStatus, string $note): PaymentOrder
    {
        return DB::transaction(function () use ($publicId, $providerStatus, $note): PaymentOrder {
            $order = PaymentOrder::query()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $order->update(['provider_status' => $providerStatus]);
            if ($order->status !== PaymentOrderStatus::PENDING) {
                return $order;
            }
            $order->update(['status' => PaymentOrderStatus::CANCELLED, 'review_note' => $note, 'reviewed_at' => now()]);
            $this->event($order, null, PaymentOrderStatus::PENDING, PaymentOrderStatus::CANCELLED, $note);

            return $order;
        });
    }

    /** Промежуточный статус провайдера (confirm_check, wrong_amount…) — только фиксируем, без начисления. */
    public function trackProviderStatus(string $publicId, string $providerStatus, ?string $note = null): void
    {
        PaymentOrder::query()->where('public_id', $publicId)->update(array_filter([
            'provider_status' => $providerStatus, 'review_note' => $note, 'updated_at' => now(),
        ], fn ($value) => $value !== null));
    }

    /** @param  list<PaymentOrderStatus>  $allowedFrom */
    private function credit(string $publicId, ?int $actorId, ?string $note, array $allowedFrom, ?string $providerStatus = null): PaymentOrder
    {
        $ownerId = PaymentOrder::query()->where('public_id', $publicId)->value('user_id');
        abort_unless($ownerId, 404);

        return DB::transaction(function () use ($publicId, $actorId, $note, $ownerId, $allowedFrom, $providerStatus): PaymentOrder {
            // Общий порядок блокировок с обменом и торговлей: сначала кошелёк, затем ордер.
            $user = DB::table('users')->where('id', $ownerId)->lockForUpdate()->first();
            $order = PaymentOrder::query()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            if ($order->status === PaymentOrderStatus::PAID && $order->credited_at !== null) {
                return $order;
            }
            if (! in_array($order->status, $allowedFrom, true)) {
                throw ValidationException::withMessages(['order' => __('payments.already_processed')]);
            }
            if (! $user || (int) $user->diamond + $order->diamonds > 2147483647) {
                throw ValidationException::withMessages(['order' => __('payments.balance_limit')]);
            }
            $from = $order->status;
            DB::table('users')->where('id', $ownerId)->increment('diamond', $order->diamonds);
            $balance = (int) DB::table('users')->where('id', $ownerId)->value('diamond');
            $order->update(array_filter([
                'status' => PaymentOrderStatus::PAID, 'reviewed_by' => $actorId, 'review_note' => $note,
                'reviewed_at' => now(), 'paid_at' => now(), 'credited_at' => now(), 'diamond_balance_after' => $balance,
                'provider_status' => $providerStatus,
            ], fn ($value) => $value !== null));
            $this->event($order, $actorId, $from, PaymentOrderStatus::PAID, $note);
            $this->notifications->notify(
                userId: (int) $ownerId, type: 'payment_credited', deduplicationKey: 'payment_order:'.$order->id,
                message: new LocalizedChatMessage('payments.credited_notification', ['order' => $order->public_id, 'diamonds' => $order->diamonds]),
            );

            return $order;
        });
    }

    public function reject(string $publicId, int $adminId, string $note): PaymentOrder
    {
        $this->assertAdmin($adminId);
        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => __('payments.rejection_reason')]);
        }

        return $this->close($publicId, $adminId, PaymentOrderStatus::REJECTED, $note);
    }

    public function cancel(string $publicId, int $userId): PaymentOrder
    {
        abort_unless(PaymentOrder::query()->where('public_id', $publicId)->where('user_id', $userId)->exists(), 404);

        return $this->close($publicId, $userId, PaymentOrderStatus::CANCELLED);
    }

    private function close(string $publicId, int $actorId, PaymentOrderStatus $status, ?string $note = null): PaymentOrder
    {
        return DB::transaction(function () use ($publicId, $actorId, $status, $note): PaymentOrder {
            $order = PaymentOrder::query()->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            if ($order->status === $status) {
                return $order;
            }
            $this->assertPending($order);
            if ($status === PaymentOrderStatus::CANCELLED && $order->isCheckoutPending()) {
                throw ValidationException::withMessages(['order' => __('payments.checkout_pending')]);
            }
            $order->update([
                'status' => $status, 'review_note' => $note,
                'reviewed_by' => $status === PaymentOrderStatus::REJECTED ? $actorId : null,
                'reviewed_at' => now(),
            ]);
            $this->event($order, $actorId, PaymentOrderStatus::PENDING, $status, $note);

            return $order;
        });
    }

    private function assertPending(PaymentOrder $order): void
    {
        if ($order->status !== PaymentOrderStatus::PENDING) {
            throw ValidationException::withMessages(['order' => __('payments.already_processed')]);
        }
    }

    private function assertAdmin(int $adminId): void
    {
        abort_unless((bool) DB::table('users')->where('id', $adminId)->value('is_admin'), 403);
    }

    private function event(PaymentOrder $order, ?int $actorId, ?PaymentOrderStatus $from, PaymentOrderStatus $to, ?string $note = null): void
    {
        DB::table('payment_order_events')->insert([
            'payment_order_id' => $order->id, 'actor_id' => $actorId, 'from_status' => $from?->value,
            'to_status' => $to->value, 'note' => $note, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
