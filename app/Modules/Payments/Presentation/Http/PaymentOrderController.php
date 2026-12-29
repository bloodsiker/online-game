<?php

declare(strict_types=1);

namespace App\Modules\Payments\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Application\Services\HeleketCheckout;
use App\Modules\Payments\Application\Services\LukoCheckout;
use App\Modules\Payments\Application\Services\MonobankCheckout;
use App\Modules\Payments\Application\Services\PaymentOrderService;
use App\Modules\Payments\Application\Services\TrybitCheckout;
use App\Modules\Payments\Domain\Enums\PaymentProvider;
use App\Modules\Payments\Infrastructure\Persistence\Models\PaymentOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class PaymentOrderController extends Controller
{
    public function __construct(
        private readonly PaymentOrderService $orders,
    ) {}

    public function store(Request $request, PaymentOrderService $service): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'diamonds' => ['required', 'integer', 'min:1', 'max:30000'],
            'request_id' => ['required', 'uuid'], 'agree' => ['accepted'],
            'currency' => ['nullable', 'string', 'in:usdt,uah,rub'],
        ]);
        $order = $service->create($request->user()->id, (int) $data['diamonds'], $data['request_id'], $data['currency'] ?? null);

        $nextUrl = route('payments.orders.show', $order->public_id);

        return $request->expectsJson()
            ? response()->json(['nextUrl' => $nextUrl])->header('Cache-Control', 'private, no-store')
            : redirect()->to($nextUrl);
    }

    public function show(Request $request, string $publicId): View
    {
        $order = $this->ownedOrder($request, $publicId);
        $providers = $order->isProviderLocked() ? [$order->provider] : $this->orders->onlineProviders();

        $providers = $order->isOnline() ? $providers : [];
        // Способ, выбранный вкладкой на странице пополнения, показываем первым.
        usort($providers, fn (PaymentProvider $a, PaymentProvider $b): int => ($b === $order->provider) <=> ($a === $order->provider));
        $cardCharge = $order->charge_currency === 'UAH' ? $order->formattedCharge() : null;
        if ($cardCharge === null && $order->charge_currency === null && in_array(PaymentProvider::MONOBANK, $providers, true)) {
            $cardCharge = number_format(MonobankCheckout::chargeMinor($order) / 100, 2, '.', ' ').' UAH';
        }
        $rubCharge = $order->charge_currency === 'RUB' ? $order->formattedCharge() : null;
        if ($rubCharge === null && $order->charge_currency === null && in_array(PaymentProvider::LUKO, $providers, true)) {
            $rubCharge = number_format(LukoCheckout::chargeMinor($order) / 100, 2, '.', ' ').' RUB';
        }

        $payload = [
            'title' => __('payments.order').' #'.$order->id,
            'labels' => __('payments'),
            'number' => $order->public_id,
            'created' => $order->created_at->format('d.m.Y H:i'),
            'amount' => $order->formattedAmount(),
            'cardCharge' => $cardCharge,
            'rubCharge' => $rubCharge,
            'diamonds' => format_money($order->diamonds),
            'status' => $order->status->value,
            'statusLabel' => $order->status->label(),
            'pending' => $order->isCheckoutPending(),
            'credited' => $order->credited_at !== null,
            'note' => $order->review_note,
            'error' => session('errors')?->first(),
            'isOnline' => $order->isOnline(),
            'lockedMethod' => $order->isProviderLocked() ? $order->provider->value : null,
            'providers' => array_map(fn (PaymentProvider $provider) => [
                'method' => $provider->value,
                'label' => match ($provider) {
                    PaymentProvider::MONOBANK => __('payments.pay_card'),
                    PaymentProvider::LUKO => __('payments.pay_rub'),
                    default => __('payments.pay_crypto').(count(array_filter($providers, fn (PaymentProvider $item): bool => $item->isCrypto())) > 1 ? ' ('.$provider->title().')' : ''),
                },
            ], array_values($providers)),
            'payUrl' => route('payments.orders.pay', $order->public_id),
            'cancelUrl' => route('payments.orders.cancel', $order->public_id),
            'statusUrl' => route('payments.orders.status', $order->public_id),
            'backUrl' => route('premium.topup'),
            'loginUrl' => route('index'),
        ];

        return view('payments::order', compact('order', 'payload'));
    }

    public function status(Request $request, string $publicId): JsonResponse
    {
        $order = $this->ownedOrder($request, $publicId);

        return response()->json([
            'status' => $order->status->value, 'status_label' => $order->status->label(),
            'checkout_pending' => $order->isCheckoutPending(),
            'credited_at' => $order->credited_at?->toIso8601String(), 'note' => $order->review_note,
            'locked_method' => $order->isProviderLocked() ? $order->provider->value : null,
            'money' => $request->user()->money, 'diamond' => $request->user()->diamond,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function pay(Request $request, string $publicId, PaymentOrderService $service, HeleketCheckout $heleket, MonobankCheckout $monobank, TrybitCheckout $trybit, LukoCheckout $luko): RedirectResponse
    {
        $order = $this->ownedOrder($request, $publicId);
        $method = $request->input('method');
        if (is_string($method) && $method !== '') {
            $provider = PaymentProvider::tryFrom($method);
            if ($provider === null) {
                throw ValidationException::withMessages(['order' => __('payments.provider_error')]);
            }
            $order = $service->switchProvider($order, $provider);
        }

        $url = match ($order->provider) {
            PaymentProvider::MONOBANK => $monobank->paymentUrl($order),
            PaymentProvider::TRYBIT => $trybit->paymentUrl($order),
            PaymentProvider::LUKO => $luko->paymentUrl($order),
            default => $heleket->paymentUrl($order),
        };

        return redirect()->away($url);
    }

    public function cancel(Request $request, string $publicId, PaymentOrderService $service): RedirectResponse|JsonResponse
    {
        $service->cancel($publicId, $request->user()->id);

        if ($request->expectsJson()) {
            return $this->status($request, $publicId);
        }

        return redirect()->route('payments.orders.show', $publicId);
    }

    private function ownedOrder(Request $request, string $publicId): PaymentOrder
    {
        return PaymentOrder::query()->where('public_id', $publicId)->where('user_id', $request->user()->id)->firstOrFail();
    }
}
