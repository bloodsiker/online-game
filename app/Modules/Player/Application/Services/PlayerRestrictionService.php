<?php

declare(strict_types=1);

namespace App\Modules\Player\Application\Services;

use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;

/**
 * Ограничивающие статусы игрока на реальное время: безмолвие (нельзя колдовать)
 * и ослепление (удары и заклинания могут промахнуться).
 */
final class PlayerRestrictionService
{
    /** Действующий (не истёкший) статус данного типа или null. */
    public function active(Player $player, ActiveEffectType $type): ?PlayerActiveEffect
    {
        return PlayerActiveEffect::query()
            ->where('player_id', $player->id)
            ->where('type', $type->value)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    /** Сколько секунд осталось безмолвия; null — игрок может колдовать. */
    public function silenceSecondsLeft(Player $player): ?int
    {
        $effect = $this->active($player, ActiveEffectType::SILENCE);
        if ($effect === null) {
            return null;
        }

        return $effect->expires_at === null ? 1 : max(1, (int) now()->diffInSeconds($effect->expires_at, false));
    }

    /** Шанс промаха из-за ослепления, 0–100 (0 — не ослеплён). */
    public function blindMissChance(Player $player): float
    {
        $effect = $this->active($player, ActiveEffectType::BLIND);

        return $effect === null ? 0.0 : min(100.0, max(0.0, (float) $effect->current_value));
    }
}
