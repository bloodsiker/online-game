<?php

namespace App\Modules\Battle\Application\Services\Combat\Boss\Mechanics;

use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\Combat\Boss\BossFightContext;

/**
 * Масова атака по гравцю
 */
class AoeAttackMechanic extends BaseBossMechanic
{
    public function requiresAction(): bool
    {
        return true;
    }

    public function execute(BossFightContext $context): void
    {
        $damagePercent = $this->getConfig('damage_percent', 30);
        $monster = $context->getLocationMonster()->monster;
        //        $baseDamage = $monster->attack;
        $baseDamage = mt_rand($monster->min_dmg, $monster->max_dmg);

        $damage = (int) (($baseDamage * $damagePercent) / 100);
        $actualDamage = $this->mitigateByPlayerArmor($context, $damage);

        $context->dealDamageToPlayer($actualDamage);

        $context->addLog(BattleLogTranslator::format(
            '<p><b class="color-aoe">💥 %s использует массовую атаку! Получено %d урона!</b></p>',
            BattleLogTranslator::contentName($monster),
            $actualDamage
        ));

        $this->markAsTriggered($context);
    }

    public function getDescription(): string
    {
        $percent = $this->getConfig('damage_percent', 30);

        return "Босс атакует всех ({$percent}% от базового урона)";
    }
}
