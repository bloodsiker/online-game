<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Traps;

use App\Modules\Battle\Application\Services\Combat\TimedEffectDeathService;
use App\Modules\Interface\Application\Services\PlayerEffectStateBroadcaster;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/**
 * Ядовитая вода: урон в диапазоне от макс. HP и яд (`effect_slug`, по умолчанию trap_poison) на `effect_seconds`,
 * каждый тик — `effect_percent` % от макс. HP.
 */
final class PoisonWaterTrap extends HazardTrap
{
    public function __construct(
        PlayerStatService $statService,
        TimedEffectDeathService $deathService,
        PlayerEffectStateBroadcaster $effectBroadcaster,
        private readonly TrapEffectApplier $effectApplier,
    ) {
        parent::__construct($statService, $deathService, $effectBroadcaster);
    }

    public function label(): string
    {
        return 'Ядовитая вода (урон + яд)';
    }

    public function configFields(): array
    {
        return [
            ...$this->commonFields('Можно использовать :damage — полученный урон. Пусто — стандартный текст.'),
            ['key' => 'effect_slug', 'label' => 'Эффект яда', 'kind' => 'effect', 'default' => 'trap_poison', 'hint' => 'Пусто — только урон, без яда.'],
            ['key' => 'effect_seconds', 'label' => 'Длительность яда, сек', 'kind' => 'number', 'default' => 60],
            ['key' => 'effect_percent', 'label' => 'Урон яда за тик, % от макс. HP', 'kind' => 'number', 'default' => 1, 'step' => '0.1'],
        ];
    }

    protected function defaultDamagePercent(): int
    {
        return 5;
    }

    protected function hitMessage(): string
    {
        return 'Под ногами булькает мутная вода — она обжигает кожу, словно кислота. Получено урона: :damage.';
    }

    protected function deathMessage(): string
    {
        return 'Ядовитая вода смыкается над вами, и болото забирает ещё одного путника.';
    }

    protected function afterHit(User $user, Player $player, LocationTrap $trap, int $hpMax): array
    {
        $slug = trim((string) $trap->setting('effect_slug', 'trap_poison'));
        if ($slug === '') {
            return [];
        }

        $seconds = max(1, (int) $trap->setting('effect_seconds', 60));
        $perTick = max(1, (int) round($hpMax * max(0.0, (float) $trap->setting('effect_percent', 1)) / 100));

        return $this->effectApplier->apply($player, $slug, $seconds, $perTick) ? [__('Вас отравила вода.')] : [];
    }
}
