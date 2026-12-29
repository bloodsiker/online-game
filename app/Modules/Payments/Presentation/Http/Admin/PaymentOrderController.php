<?php

declare(strict_types=1);

namespace App\Modules\Payments\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Application\Services\ManagePaymentSettings;
use App\Modules\Payments\Application\Services\PaymentOrderService;
use App\Modules\Payments\Domain\Enums\PaymentOrderStatus;
use App\Modules\Payments\Domain\Enums\PaymentProvider;
use App\Modules\Payments\Infrastructure\Luko\LukoClient;
use App\Modules\Payments\Infrastructure\Nbu\NbuExchangeRate;
use App\Modules\Payments\Infrastructure\Persistence\Models\PaymentOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

final class PaymentOrderController extends Controller
{
    public function __construct(
        private readonly ManagePaymentSettings $paymentSettings,
        private readonly NbuExchangeRate $exchangeRate,
    ) {}

    public function index(Request $request, PaymentOrderService $service, LukoClient $luko): View
    {
        $filter = $request->validate([
            'status' => ['nullable', Rule::enum(PaymentOrderStatus::class)],
            'user_id' => ['nullable', 'integer', 'min:1'], 'order' => ['nullable', 'uuid'],
        ]);
        $orders = PaymentOrder::query()->with(['user', 'reviewer'])
            ->when($filter['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filter['user_id'] ?? null, fn ($query, $value) => $query->where('user_id', $value))
            ->when($filter['order'] ?? null, fn ($query, $value) => $query->where('public_id', $value))
            ->orderByDesc('id')->paginate(50)->withQueryString();

        return view('payments::admin.index', [
            'orders' => $orders, 'statuses' => PaymentOrderStatus::cases(),
            'settings' => DB::table('payment_settings')->find(1),
            'currentRate' => $this->exchangeRate->current(),
            'rateHistory' => $this->exchangeRate->history(30),
            'providers' => $this->providerRows($service, $luko),
        ]);
    }

    public function show(string $publicId): View
    {
        $order = PaymentOrder::query()->with(['user', 'reviewer'])->where('public_id', $publicId)->firstOrFail();
        $events = DB::table('payment_order_events')->leftJoin('users', 'users.id', '=', 'payment_order_events.actor_id')
            ->where('payment_order_id', $order->id)->select('payment_order_events.*', 'users.name as actor_name')->orderBy('payment_order_events.id')->get();

        return view('payments::admin.show', compact('order', 'events'));
    }

    public function confirm(Request $request, string $publicId, PaymentOrderService $service): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000'], 'confirmed_payment' => ['accepted']]);
        $service->confirm($publicId, $request->user()->id, $data['note'] ?? null);

        return redirect()->route('admin.payment_orders.show', $publicId)->with('message', 'Оплата подтверждена. Бриллианты начислены.');
    }

    public function reject(Request $request, string $publicId, PaymentOrderService $service): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);
        $service->reject($publicId, $request->user()->id, $data['note']);

        return redirect()->route('admin.payment_orders.show', $publicId)->with('message', 'Ордер отклонён.');
    }

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'diamond_price' => ['required', 'regex:/^\d{1,5}(?:\.\d{1,2})?$/D'],
            'minimum_amount' => ['required', 'regex:/^\d{1,7}(?:\.\d{1,2})?$/D'],
            'is_enabled' => ['required', 'boolean'],
        ]);
        $this->paymentSettings->execute($data);

        return redirect()->route('admin.payment_orders.index')->with('message', 'Настройки покупки сохранены.');
    }

    /** Включение/выключение провайдеров; ключи остаются в env. */
    public function providers(Request $request, PaymentOrderService $service): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'array'],
            'enabled.*' => ['string', Rule::enum(PaymentProvider::class)],
        ]);
        $enabled = array_map(fn (string $code): PaymentProvider => PaymentProvider::from($code), $data['enabled'] ?? []);
        $service->setDisabledProviders(array_values(array_filter(PaymentProvider::online(), fn (PaymentProvider $provider): bool => ! in_array($provider, $enabled, true))));

        return redirect()->route('admin.payment_orders.index')->with('message', 'Платёжные провайдеры сохранены.');
    }

    /** Ручной запрос курса НБУ на сегодня (помимо ночной задачи планировщика). */
    public function syncRate(NbuExchangeRate $rates): RedirectResponse
    {
        try {
            $rate = $rates->sync();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('admin.payment_orders.index')->withErrors(['rate' => 'Не удалось получить курс НБУ: '.$e->getMessage()]);
        }

        return redirect()->route('admin.payment_orders.index')
            ->with('message', 'Курс НБУ обновлён: '.number_format($rate, 4, '.', ' ').' грн за 1 USD.');
    }

    /** @return list<array{code: string, title: string, method: string, keys: string, configured: bool, enabled: bool, webhook: string, rate: ?string}> */
    private function providerRows(PaymentOrderService $service, LukoClient $luko): array
    {
        $disabled = $service->disabledProviders();

        return array_map(fn (PaymentProvider $provider): array => [
            'code' => $provider->value,
            'title' => $provider->title(),
            'method' => $provider->method(),
            'keys' => $provider->envKeys(),
            'configured' => $service->isConfigured($provider),
            'enabled' => ! in_array($provider, $disabled, true),
            'webhook' => url('/payments/'.$provider->value.'/webhook'),
            'rate' => $provider === PaymentProvider::LUKO && $luko->isConfigured() ? number_format($luko->usdToRub(), 2, '.', ' ').' ₽ за 1 USD' : null,
        ], [PaymentProvider::HELEKET, PaymentProvider::TRYBIT, PaymentProvider::MONOBANK, PaymentProvider::LUKO]);
    }
}
