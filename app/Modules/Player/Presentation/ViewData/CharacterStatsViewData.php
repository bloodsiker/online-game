<?php

declare(strict_types=1);

namespace App\Modules\Player\Presentation\ViewData;

use App\Modules\Battle\Application\Services\Combat\HitCalculator;
use App\Modules\Player\Application\DTOs\CharacterDTO;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Share\Domain\Enums\Element;

final class CharacterStatsViewData
{
    public static function from(CharacterDTO $character): array
    {
        $stats = $character->stats;
        $bases = [
            'strength' => $character->baseStrength,
            'intuition' => $character->baseIntuition,
            'agility' => $character->baseAgility,
            'intelligence' => $character->baseIntelligence,
            'wisdom' => $character->baseWisdom,
            'endurance' => $character->baseEndurance,
        ];
        $full = [
            'strength' => $stats->getStrength(),
            'intuition' => $stats->getInt(),
            'agility' => $stats->getAgility(),
            'intelligence' => $stats->getIntelligence(),
            'wisdom' => $stats->getMud(),
            'endurance' => $stats->getEndurance(),
        ];
        $values = [];
        foreach ($bases as $key => $base) {
            $debuff = $stats->getDebuffReduction($key);
            $values[$key] = self::value($base, debuff: $debuff, bonus: $full[$key] + $debuff - $base);
        }

        $class = ['label' => $stats->getDisplayCombatClassLabel(), 'color' => $stats->getDisplayCombatClassColor()];
        $armorCut = (int) round(HitCalculator::armorMitigation(
            (float) $stats->getArmor(), (int) $character->level, (int) $character->level,
        ) * 100);

        return [
            'elements' => self::elements($stats),
            'allocation' => ['free' => $character->freeStats, 'bases' => $bases, 'full' => $full],
            'class' => $class,
            'hp' => [
                'current' => $character->hpNow,
                'max' => $stats->getHpMax(),
                'details' => self::withEffects($stats, 'hp_max', $stats->getHpMax()),
            ],
            'mp' => [
                'current' => $character->mpNow,
                'max' => $stats->getMpMax(),
                'details' => self::withEffects($stats, 'mp_max', $stats->getMpMax()),
            ],
            'values' => $values + [
                'class' => self::value($class['label']),
                'damage' => self::value(
                    format_money($character->weaponDamage['min']).' – '.format_money($character->weaponDamage['max']),
                    buff: (int) round(array_sum($character->weaponDamageBuff) / 2),
                    debuff: (int) round(array_sum($character->weaponDamageDebuff) / 2),
                ),
                'armor' => self::withEffects($stats, 'armor', $stats->getArmor(), annotation: [
                    'text' => '(−'.$armorCut.'%)',
                    'title' => __('Примерное снижение физического урона от монстра вашего уровня'),
                ]),
                'critical' => self::withEffects($stats, 'critical', $stats->getCritical()),
                'crit_damage' => self::withEffects($stats, 'crit_damage', $stats->getCritDamage(), suffix: '%'),
                'dodge' => self::withEffects($stats, 'dodge', $stats->getDodge()),
                'block_chance' => self::value($stats->getBlockChance(), suffix: '%'),
                'block_flat' => self::value($stats->getBlockFlat()),
                'block_percent' => self::value($stats->getBlockPercent(), suffix: '%'),
                'mana_barrier' => self::value($stats->getManaBarrier() > 0 ? min(60, $stats->getManaBarrier()).'%' : ''),
                'accuracy' => self::value($stats instanceof StatSheet && $stats->accuracy > 0 ? (string) $stats->accuracy : ''),
                'crit_resist' => self::value($stats instanceof StatSheet && $stats->critResist > 0 ? '−'.$stats->critResist.'%' : ''),
                'magic_attack' => self::withEffects($stats, 'magic_attack', $stats->getMagicAttack()),
                'magic_resistance' => self::withEffects($stats, 'magic_resistance', $stats->getMagicResistance()),
                'magic_critical' => self::withEffects($stats, 'magic_critical', $stats->getMagicCriticalChance(), suffix: '%'),
            ],
        ];
    }

    /**
     * Стихии персонажа для блока «Стихии»: атака по каждой руке с оружием и сопротивления по каждой стихии.
     * Меняются только сменой экипировки, поэтому рисуются сервером и не обновляются скриптом.
     *
     * @return array{attack: list<array{label: string, value: int, color: string, hand: string}>, resists: list<array{label: string, value: int, color: string}>}
     */
    private static function elements(StatSheet $stats): array
    {
        $hands = ['left' => __('левая рука'), 'right' => __('правая рука')];
        $attack = [];
        foreach ($stats->elementByHand as $side => $hand) {
            $attack[] = [
                'label' => $hand['element']->label(),
                'value' => (int) $hand['power'],
                'color' => $hand['element']->color(),
                'hand' => count($stats->elementByHand) > 1 ? $hands[$side] ?? '' : '',
            ];
        }

        $resists = [];
        foreach (Element::cases() as $element) {
            if (($value = $stats->elementResist($element)) > 0) {
                $resists[] = ['label' => $element->label(), 'value' => $value, 'color' => $element->color()];
            }
        }

        return ['attack' => $attack, 'resists' => $resists];
    }

    private static function withEffects(StatSheet $stats, string $key, int $number, string $suffix = '', ?array $annotation = null): array
    {
        return self::value(
            $number,
            buff: $stats->getBuffBonus($key),
            debuff: $stats->getDebuffReduction($key),
            suffix: $suffix,
            annotation: $annotation,
        );
    }

    private static function value(int|string $number, int $buff = 0, int $debuff = 0, int $bonus = 0, string $suffix = '', ?array $annotation = null): array
    {
        $modifiers = [];
        if ($bonus !== 0) {
            $modifiers[] = [
                'kind' => $bonus > 0 ? 'bonus' : 'penalty',
                'text' => '('.($bonus > 0 ? '+' : '').$bonus.')',
                'title' => null,
            ];
        }
        if ($buff > 0) {
            $modifiers[] = ['kind' => 'buff', 'text' => '(+'.$buff.$suffix.')', 'title' => __('Усилено активным баффом')];
        }
        if ($annotation !== null) {
            $modifiers[] = ['kind' => 'annotation', ...$annotation];
        }
        if ($debuff > 0) {
            $modifiers[] = ['kind' => 'debuff', 'text' => '(-'.$debuff.$suffix.')', 'title' => __('Снижено активным дебаффом')];
        }

        return ['text' => $number.$suffix, 'modifiers' => $modifiers];
    }
}
