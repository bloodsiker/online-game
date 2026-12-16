<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemEffect\Strategies;

use App\Modules\Item\Application\ItemEffect\ValueObjects\ItemEffectValue;
use App\Modules\Item\Domain\Exceptions\ItemUseBlockedException;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;

/**
 * «Свиток расширения хранилища»: насовсем добавляет value ячеек в личное хранилище героя (users.warehouse_count),
 * но не выше config('game.warehouse_max_capacity'). Если до потолка остаётся меньше value — добавляется остаток.
 * Когда потолок уже достигнут, применение отклоняется, а транзакция использования откатывается вместе со списанием свитка.
 */
final class ExpandWarehouseStrategy implements ItemEffectStrategyInterface
{
    public function apply(Player $player, ItemEffectValue $effect, ?int $hpMax = null, ?int $mpMax = null): void
    {
        $this->expand($player, $effect);
    }

    /** @return array{added: int, capacity: int, max: int} */
    public function expand(Player $player, ItemEffectValue $effect): array
    {
        if (! $effect->isFlat() || $effect->value <= 0 || $effect->durationSeconds !== null) {
            throw new ItemUseBlockedException(
                message: __('Неверно настроено расширение хранилища. Обратитесь к администрации.'),
                errorCode: 'invalid_warehouse_expansion',
            );
        }

        // Транзакция использования предмета уже держит блокировку строки владельца.
        $user = $player->user;
        $max = max(0, (int) config('game.warehouse_max_capacity'));
        $current = (int) $user->warehouse_count;
        $added = min((int) $effect->value, max(0, $max - $current));

        if ($added <= 0) {
            throw new ItemUseBlockedException(
                message: __('Личное хранилище уже достигло максимального размера: :max ячеек.', ['max' => $max]),
                errorCode: 'warehouse_max_capacity',
            );
        }

        $user->increment('warehouse_count', $added);

        return ['added' => $added, 'capacity' => $current + $added, 'max' => $max];
    }
}
