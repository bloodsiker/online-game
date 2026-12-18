<?php

declare(strict_types=1);

namespace App\Modules\Clan\Domain\Services;

use App\Modules\Clan\Domain\Models\ClanWarehouseContribution;
use App\Modules\Clan\Domain\Models\ClanWarehouseLevel;
use Illuminate\Support\Collection;

/**
 * Прогресс постройки уровня хранилища. Ресурс — монеты (ключ 0) или share_item_id.
 * Общий процент — среднее по ресурсам; вклад игрока — его доля в том же среднем,
 * так что сумма процентов всех игроков равна общему прогрессу.
 */
final class ClanWarehouseBuildProgress
{
    /** @var array<int, int> */
    private array $totals = [];

    /** @var array<int, array<int, int>> userId => resource => amount */
    private array $byUser = [];

    /**
     * @param  array<int, int>  $required  ресурс => сколько нужно
     * @param  Collection<int, ClanWarehouseContribution>  $contributions
     */
    public function __construct(public readonly array $required, Collection $contributions)
    {
        foreach ($contributions as $contribution) {
            $resource = (int) $contribution->share_item_id;
            $amount = (int) $contribution->amount;
            $this->totals[$resource] = ($this->totals[$resource] ?? 0) + $amount;
            $this->byUser[(int) $contribution->user_id][$resource] = ($this->byUser[(int) $contribution->user_id][$resource] ?? 0) + $amount;
        }
    }

    /** @param  Collection<int, ClanWarehouseContribution>  $contributions */
    public static function forLevel(ClanWarehouseLevel $level, Collection $contributions): self
    {
        $required = [];
        if ($level->money > 0) {
            $required[ClanWarehouseContribution::MONEY] = (int) $level->money;
        }
        foreach ($level->items as $item) {
            if ($item->count > 0) {
                $required[(int) $item->share_item_id] = (int) $item->count;
            }
        }

        return new self($required, $contributions);
    }

    public function contributed(int $resource): int
    {
        return min($this->required[$resource] ?? 0, $this->totals[$resource] ?? 0);
    }

    public function remaining(int $resource): int
    {
        return max(0, ($this->required[$resource] ?? 0) - ($this->totals[$resource] ?? 0));
    }

    public function isComplete(): bool
    {
        foreach (array_keys($this->required) as $resource) {
            if ($this->remaining($resource) > 0) {
                return false;
            }
        }

        return true;
    }

    public function percent(): float
    {
        if ($this->required === []) {
            return 100.0;
        }

        $sum = 0.0;
        foreach ($this->required as $resource => $required) {
            $sum += $this->contributed($resource) / $required;
        }

        return round($sum / count($this->required) * 100, 2);
    }

    public function userAmount(int $userId, int $resource): int
    {
        return $this->byUser[$userId][$resource] ?? 0;
    }

    public function userPercent(int $userId): float
    {
        if ($this->required === []) {
            return 0.0;
        }

        $sum = 0.0;
        foreach ($this->required as $resource => $required) {
            $sum += min($required, $this->userAmount($userId, $resource)) / $required;
        }

        return round($sum / count($this->required) * 100, 2);
    }

    /** @return list<int> игроки по убыванию вклада */
    public function userIds(): array
    {
        $ids = array_keys($this->byUser);
        usort($ids, fn (int $a, int $b): int => $this->userPercent($b) <=> $this->userPercent($a));

        return $ids;
    }
}
