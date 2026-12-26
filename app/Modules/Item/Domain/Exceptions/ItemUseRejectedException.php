<?php

declare(strict_types=1);

namespace App\Modules\Item\Domain\Exceptions;

use RuntimeException;

/** Предмет нельзя использовать: сообщение уходит игроку, статус — HTTP-код ответа. */
final class ItemUseRejectedException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
