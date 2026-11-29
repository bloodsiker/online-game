<?php

declare(strict_types=1);

namespace App\Modules\Item\Domain\Exceptions;

use RuntimeException;

/** Сундук нельзя открыть: его уже забрали, он заперт или событие не даёт его открыть. Сообщение — для игрока. */
final class ChestUnavailableException extends RuntimeException {}
