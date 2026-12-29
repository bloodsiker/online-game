<?php

declare(strict_types=1);

namespace App\Modules\Payments\Domain\Events;

use App\Modules\Payments\Infrastructure\Persistence\Models\PaymentOrder;
use Illuminate\Foundation\Events\Dispatchable;

/** Игрок создал новый ордер на покупку бриллиантов (повтор того же request_id не считается). */
final class PaymentOrderCreated
{
    use Dispatchable;

    public function __construct(public readonly PaymentOrder $order) {}
}
