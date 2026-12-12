<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat\Boss\Mechanics;

use App\Modules\Battle\Application\Services\Combat\Boss\BossFightContext;

/**
 * Воскрешение: босс, убитый до нуля, сразу поднимается с долей HP. Саму механику обычный цикл
 * не запускает (босс при 0 HP уже не действует) — её читает BossRevivalService в момент смерти.
 *
 * config:
 *   max_revives: int — сколько раз босс может воскреснуть (по умолчанию 1)
 *   hp_percent: int — с каким % максимума HP он поднимается (по умолчанию 50)
 *   resummon: bool — после воскрешения снова разрешить призыв миньонов (по умолчанию true)
 */
class ReviveMechanic extends BaseBossMechanic
{
    public function canTrigger(BossFightContext $context): bool
    {
        return false;
    }

    public function execute(BossFightContext $context): void {}

    public function getDescription(): string
    {
        $times = max(1, (int) $this->getConfig('max_revives', 1));
        $percent = max(1, min(100, (int) $this->getConfig('hp_percent', 50)));

        return "Босс воскресает после смерти: {$times} раз(а), с {$percent}% здоровья";
    }
}
