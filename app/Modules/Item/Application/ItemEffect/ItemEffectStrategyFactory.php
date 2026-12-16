<?php

namespace App\Modules\Item\Application\ItemEffect;

use App\Modules\Item\Application\ItemEffect\Strategies\BuffAttackStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\BuffDefenseStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\CureDebuffStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\ExpandWarehouseStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\GrantDiamondsStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\GrantPremiumStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\GrantReputationStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\HealHpStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\HealMpStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\ItemEffectStrategyInterface;
use App\Modules\Item\Application\ItemEffect\Strategies\ProduceItemStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\RespecStatsStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\RestoreLostExpStrategy;
use App\Modules\Share\Domain\Enums\ItemEffectType;

class ItemEffectStrategyFactory
{
    /** @var array<string, class-string<ItemEffectStrategyInterface>> */
    private static array $strategies = [
        ItemEffectType::HEAL_HP->value => HealHpStrategy::class,
        ItemEffectType::HEAL_MP->value => HealMpStrategy::class,
        ItemEffectType::BUFF_ATTACK->value => BuffAttackStrategy::class,
        ItemEffectType::BUFF_DEFENSE->value => BuffDefenseStrategy::class,
        ItemEffectType::RESTORE_LOST_EXP->value => RestoreLostExpStrategy::class,
        ItemEffectType::RESPEC_STATS->value => RespecStatsStrategy::class,
        ItemEffectType::GRANT_DIAMONDS->value => GrantDiamondsStrategy::class,
        ItemEffectType::CURE_POISON->value => CureDebuffStrategy::class,
        ItemEffectType::CURE_BLEED->value => CureDebuffStrategy::class,
        ItemEffectType::CURE_BURN->value => CureDebuffStrategy::class,
        ItemEffectType::CURE_PARALYSIS->value => CureDebuffStrategy::class,
        ItemEffectType::PRODUCE_ITEM->value => ProduceItemStrategy::class,
        ItemEffectType::GRANT_REPUTATION->value => GrantReputationStrategy::class,
        ItemEffectType::GRANT_PREMIUM->value => GrantPremiumStrategy::class,
        ItemEffectType::EXPAND_WAREHOUSE->value => ExpandWarehouseStrategy::class,
    ];

    public static function make(ItemEffectType $type): ItemEffectStrategyInterface
    {
        $strategyClass = self::$strategies[$type->value] ?? null;

        if ($strategyClass === null) {
            throw new \InvalidArgumentException("No strategy found for effect type: {$type->value}");
        }

        return app($strategyClass);
    }
}
