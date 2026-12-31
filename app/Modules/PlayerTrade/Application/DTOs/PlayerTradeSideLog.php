<?php

declare(strict_types=1);

namespace App\Modules\PlayerTrade\Application\DTOs;

use App\Modules\Item\Infrastructure\Persistence\Models\ItemActionLog;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;

/** Что одна сторона отдала в сделке: предметы из лога, монеты и сколько позиций уже не восстановить. */
final readonly class PlayerTradeSideLog
{
    /**
     * @param  Collection<int, ItemActionLog>  $items
     */
    public function __construct(
        public ?User $giver,
        public ?User $receiver,
        public Collection $items,
        public int $money,
        public int $lostItems,
    ) {}

    public function isEmpty(): bool
    {
        return $this->items->isEmpty() && $this->money === 0 && $this->lostItems === 0;
    }
}
