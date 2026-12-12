<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\Mappers;

use App\Modules\Interface\Application\DTOs\HeroEffectDTO;
use App\Modules\Interface\Application\DTOs\HeroPageDTO;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class HeroPageViewMapper
{
    public function map(Player $player, StatSheet $playerDecorator, Collection $activeEffects): HeroPageDTO
    {
        return new HeroPageDTO(
            player: $player,
            playerDecorator: $playerDecorator,
            activeEffects: $this->mapEffects($activeEffects, now()),
        );
    }

    /** @return list<HeroEffectDTO> */
    public function mapEffects(Collection $activeEffects, CarbonInterface $now, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return $activeEffects->map(function ($activeEffect) use ($now, $locale): HeroEffectDTO {
            $name = $activeEffect->effect?->getTranslation('name', $locale)
                ?? __($activeEffect->type?->label() ?? 'Эффект', [], $locale);

            $remainingSeconds = $activeEffect->expires_at
                ? (int) $now->diffInSeconds($activeEffect->expires_at, false)
                : $this->remainingBattleEffectSeconds($activeEffect, $now);

            // Повна тривалість для таймлайна: щоб після перезавантаження
            // кільце продовжувалось з середини, а не стартувало повним.
            $appliedAt = $activeEffect->applied_at ?? null;
            $totalSeconds = ($activeEffect->expires_at && $appliedAt)
                ? (int) $appliedAt->diffInSeconds($activeEffect->expires_at, false)
                : $remainingSeconds;

            $isCurse = $activeEffect->type?->isDoT() || $activeEffect->type?->isControl() || $activeEffect->type?->isRestriction()
                || ($activeEffect->effect && in_array($activeEffect->effect->type, ['debuff']));

            return new HeroEffectDTO(
                id: $activeEffect->frontendId(),
                name: $name,
                duration: max(0, $remainingSeconds),
                totalDuration: max(1, $remainingSeconds, $totalSeconds),
                isCurse: $isCurse,
                image: $activeEffect->effect?->image,
                description: $activeEffect->effect?->getTranslation('description', $locale),
            );
        })->values()->all();
    }

    private function remainingBattleEffectSeconds(mixed $activeEffect, CarbonInterface $now): int
    {
        if ($activeEffect->battle_id === null || ! $activeEffect->type?->isDoT()) {
            return 0;
        }

        $tickSeconds = max(1, (int) ($activeEffect->effect?->tick_interval
            ?: config('game.player_heartbeat_seconds', 10)));
        $lastTickAt = $activeEffect->last_tick_at ?? $activeEffect->applied_at ?? $now;
        $elapsed = max(0, (int) $lastTickAt->diffInSeconds($now));
        $untilNextTick = max(0, $tickSeconds - min($tickSeconds, $elapsed));

        return $untilNextTick + max(0, (int) $activeEffect->stacks - 1) * $tickSeconds;
    }
}
