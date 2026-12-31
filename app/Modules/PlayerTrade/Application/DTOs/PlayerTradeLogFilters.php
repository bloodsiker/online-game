<?php

declare(strict_types=1);

namespace App\Modules\PlayerTrade\Application\DTOs;

use App\Modules\PlayerTrade\Infrastructure\Persistence\Models\PlayerTradeSession;
use Illuminate\Http\Request;

final readonly class PlayerTradeLogFilters
{
    public const STATUSES = [
        PlayerTradeSession::COMPLETED => 'Завершённые',
        PlayerTradeSession::CANCELLED => 'Отменённые',
        'all' => 'Все',
    ];

    public function __construct(
        public string $user = '',
        public string $item = '',
        public string $status = PlayerTradeSession::COMPLETED,
        public ?int $tradeId = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $status = (string) $request->query('status', PlayerTradeSession::COMPLETED);
        $tradeId = $request->integer('trade');

        return new self(
            user: trim((string) $request->query('user', '')),
            item: trim((string) $request->query('item', '')),
            status: array_key_exists($status, self::STATUSES) ? $status : PlayerTradeSession::COMPLETED,
            tradeId: $tradeId > 0 ? $tradeId : null,
        );
    }
}
