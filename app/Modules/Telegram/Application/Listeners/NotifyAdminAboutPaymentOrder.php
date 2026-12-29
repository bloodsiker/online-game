<?php

declare(strict_types=1);

namespace App\Modules\Telegram\Application\Listeners;

use App\Modules\Payments\Domain\Events\PaymentOrderCreated;
use App\Modules\Payments\Infrastructure\Persistence\Models\PaymentOrder;
use App\Modules\Telegram\Application\Jobs\SendAdminTelegramMessage;

final class NotifyAdminAboutPaymentOrder
{
    public function handle(PaymentOrderCreated $event): void
    {
        if (! SendAdminTelegramMessage::enabled()) {
            return;
        }

        SendAdminTelegramMessage::dispatch($this->message(order: $event->order->loadMissing('user')));
    }

    public function message(PaymentOrder $order): string
    {
        $name = $order->user?->name ?? 'ID '.$order->user_id;

        return implode("\n", [
            '💎 <b>Новый ордер на покупку</b>',
            '',
            '👤 <a href="'.e(route('info.user', ['id' => $order->user_id])).'">'.e($name).'</a> (#'.$order->user_id.')',
            '💎 '.number_format($order->diamonds, 0, '.', ' ').' бриллиантов — '.e($order->formattedAmount()),
            '💳 '.e($order->provider->title().' — '.$order->provider->method()),
            '🧾 <a href="'.e(route('admin.payment_orders.show', $order->public_id)).'">Ордер #'.$order->id.'</a>',
        ]);
    }
}
