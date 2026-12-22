<?php

declare(strict_types=1);

namespace App\Modules\Player\Domain\DTO;

use App\Modules\Battle\Domain\Contracts\ElementalCombatant;
use App\Modules\Battle\Domain\Contracts\FightHitInterface;
use App\Modules\Battle\Domain\Enums\CombatClass;
use App\Modules\Share\Domain\Enums\Element;

class StatSheet implements ElementalCombatant, FightHitInterface
{
    public int $strength = 0;

    public int $intuition = 0;

    public int $agility = 0;

    /**
     * «Родные» первичные статы игрока без учёта бонусов экипировки/камней/рун —
     * используются только для определения боевого класса (см. combatClassShares()),
     * чтобы временный +agility с руны не превращал крит-билд в «Гибрид».
     */
    public int $baseStrength = 0;

    public int $baseAgility = 0;

    public int $baseIntuition = 0;

    public int $wisdom = 0;

    public int $intelligence = 0;

    /** Отвечает только за HP: не входит в определение боевого класса (танк/уворот/крит) */
    public int $endurance = 0;

    public int $dodge = 0;

    public int $critical = 0;

    public int $armor = 0;

    /** Доля брони цели, которую игнорируют физические удары игрока (пассивка «Пробивание брони»), 0..1 */
    public float $armorPierce = 0.0;

    /** Погода (туман): множитель шансов крита/уворота игрока и обратный — уворота противника, 1.0 — без влияния */
    public float $weatherChanceFactor = 1.0;

    public int $hpMax = 0;

    public int $mpMax = 0;

    public int $leftMinDmg = 0;

    public int $leftMaxDmg = 0;

    public int $rightMinDmg = 0;

    public int $rightMaxDmg = 0;

    public int $magicAttack = 0;

    public int $magicDamagePercent = 0;

    public int $magicResistance = 0;

    public int $magicCritical = 0;

    /** Множитель критического урона, % (150 = ×1.5) */
    public int $critDamage = 150;

    /** Множитель магического критического урона, % — целиком с экипировки, не от Интуиции */
    public int $magicCritDamage = 175;

    public int $level = 1;

    public int $freeStats = 0;

    /** Блок щитом: шанс срабатывания, % */
    public int $blockChance = 0;

    /** Блок щитом: фиксированное поглощение+отражение урона при срабатывании */
    public int $blockFlat = 0;

    /** Блок щитом: процент урона, поглощаемый+отражаемый при срабатывании */
    public int $blockPercent = 0;

    /** Магический барьер: % входящего физического урона, который поглощает мана (см. MonsterAttackService) */
    public int $manaBarrier = 0;

    /** Меткость: вычитается из уворота цели при расчёте шанса уворота (см. HitCalculator::isDodge) */
    public int $accuracy = 0;

    /** Стойкость: −% к силе входящих критов, уже с потолком (см. PlayerStatFormulas::resistedCritDamage) */
    public int $critResist = 0;

    public CombatClass $combatClass = CombatClass::TANK;

    /** Атакующая стихия с оружия в руках (null — нет) и её сила */
    public ?Element $elementAttack = null;

    public int $elementPower = 0;

    /** @var array<string, array{element: Element, power: int}> стихия оружия по руке ('left'/'right') */
    public array $elementByHand = [];

    /** @var array<string, int> сопротивления по стихиям (ключ — Element::value), сумма по доспехам и щиту */
    public array $elementResists = [];

    /** @var StatModifier[] */
    public array $modifiers = [];

    /**
     * На сколько каждая характеристика СЕЙЧАС занижена активными дебаффами
     * (Страх, Разрыв брони, Обморожение, Слабость...) — положительное число,
     * «на сколько единиц меньше, чем было бы без них». Считается в
     * PlayerStatService::buildSheet() вторым проходом без отрицательных
     * модификаторов, тем же алгоритмом, что и основной расчёт — не
     * приближение, а точная разница. Ключи — те же, что у StatModifier::$stat
     * (armor, dodge, critical, magic_attack, left_min_dmg, ...).
     *
     * @var array<string, int>
     */
    public array $debuffReduction = [];

    public function getDebuffReduction(string $stat): int
    {
        return $this->debuffReduction[$stat] ?? 0;
    }

    /** На сколько единиц характеристику подняли временные баффы (эликсиры, заклинания). */
    public array $buffBonus = [];

    public function getBuffBonus(string $stat): int
    {
        return (int) round($this->buffBonus[$stat] ?? 0);
    }

    // FightHitInterface
    public function elementAttack(): ?Element
    {
        return $this->elementAttack;
    }

    public function elementPower(): int
    {
        return $this->elementAttack === null ? 0 : $this->elementPower;
    }

    /**
     * Стихия удара конкретной рукой: только стихия оружия в этой руке.
     * Без руки (магия, особые удары) — общая стихия игрока.
     *
     * @return array{0: ?Element, 1: int}
     */
    public function elementForHand(?string $handSide): array
    {
        if ($handSide === null) {
            return [$this->elementAttack(), $this->elementPower()];
        }
        $hand = $this->elementByHand[$handSide] ?? null;

        return [$hand['element'] ?? null, $hand['power'] ?? 0];
    }

    public function elementResist(Element $element): int
    {
        return (int) ($this->elementResists[$element->value] ?? 0);
    }

    public function getArmor(): int
    {
        return $this->armor;
    }

    public function getMagicResistance(): int
    {
        return $this->magicResistance;
    }

    public function getMagicAttack(): int
    {
        return $this->magicAttack;
    }

    public function getMagicDamagePercent(): int
    {
        return $this->magicDamagePercent;
    }

    public function getMagicCriticalChance(): int
    {
        return $this->magicCritical;
    }

    public function getDodge(): int
    {
        return $this->dodge;
    }

    public function getCritical(): int
    {
        return $this->critical;
    }

    public function getCombatClass(): CombatClass
    {
        return $this->combatClass;
    }

    /** Сила магической ветки — среднее Интеллекта и Мудрости; сравнивается с самой большой физической характеристикой. */
    private function magicStat(): float
    {
        return ($this->intelligence + $this->wisdom) / 2;
    }

    private function topPhysicalStat(): float
    {
        return (float) max($this->baseStrength, $this->baseAgility, $this->baseIntuition);
    }

    /** Маг, если магическая ветка превосходит любую физическую характеристику (только отображение архетипа). */
    private function isMageArchetype(): bool
    {
        return $this->magicStat() > $this->topPhysicalStat();
    }

    /** Подтип мага: 'destroyer' (Интеллект), 'keeper' (Мудрость), 'universal' (примерно поровну, разница ≤ 15%). */
    private function mageSubtype(): string
    {
        $intel = (float) $this->intelligence;
        $wisdom = (float) $this->wisdom;
        $max = max($intel, $wisdom, 1.0);

        return match (true) {
            abs($intel - $wisdom) / $max <= 0.15 => 'universal',
            $intel > $wisdom => 'destroyer',
            default => 'keeper',
        };
    }

    public function getDisplayCombatClassLabel(): string
    {
        if ($this->isMageArchetype()) {
            if ($this->topPhysicalStat() >= 0.85 * $this->magicStat()) {
                $shares = $this->combatClassShares();
                $top = CombatClass::from((string) array_search(max($shares), $shares, true));

                return 'Гибрид: Маг/'.$top->getLabel();
            }

            return match ($this->mageSubtype()) {
                'destroyer' => 'Маг-разрушитель',
                'keeper' => 'Маг-хранитель',
                default => 'Маг-универсал',
            };
        }

        $shares = $this->combatClassShares();
        $maxShare = max($shares);
        $minShare = min($shares);

        if (($maxShare - $minShare) <= 0.10) {
            return 'Универсал';
        }

        arsort($shares);
        $classes = array_keys($shares);
        $primary = CombatClass::from($classes[0]);
        $secondary = CombatClass::from($classes[1]);

        if (($shares[$classes[0]] - $shares[$classes[1]]) <= 0.15) {
            return 'Гибрид: '.$primary->getLabel().'/'.$secondary->getLabel();
        }

        return $primary->getLabel();
    }

    public function getDisplayCombatClassColor(): string
    {
        if ($this->isMageArchetype()) {
            return match ($this->mageSubtype()) {
                'destroyer' => '#a03a3a',
                'keeper' => '#3a6aa0',
                default => '#5a3a8a',
            };
        }

        $shares = $this->combatClassShares();
        $maxShare = max($shares);
        $minShare = min($shares);

        if (($maxShare - $minShare) <= 0.10) {
            return '#6b5a2a';
        }

        arsort($shares);
        $classes = array_keys($shares);

        if (($shares[$classes[0]] - $shares[$classes[1]]) <= 0.15) {
            return '#6a4a7a';
        }

        return match (CombatClass::from($classes[0])) {
            CombatClass::TANK => '#3a5a8a',
            CombatClass::DODGE => '#3a7a4a',
            CombatClass::CRIT => '#8a3a3a',
        };
    }

    public function getClassShare(CombatClass $class): float
    {
        return $this->combatClassShares()[$class->value];
    }

    /** @return array<string, float> */
    private function combatClassShares(): array
    {
        $str = (float) $this->baseStrength;
        $agil = (float) $this->baseAgility;
        $int = (float) $this->baseIntuition;
        $total = max(1.0, $str + $agil + $int);

        return [
            CombatClass::TANK->value => $str / $total,
            CombatClass::DODGE->value => $agil / $total,
            CombatClass::CRIT->value => $int / $total,
        ];
    }

    public function getCritDamage(): int
    {
        return $this->critDamage;
    }

    public function getMagicCritDamage(): int
    {
        return $this->magicCritDamage;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function getBlockChance(): int
    {
        return $this->blockChance;
    }

    public function getManaBarrier(): int
    {
        return $this->manaBarrier;
    }

    public function getBlockFlat(): int
    {
        return $this->blockFlat;
    }

    public function getBlockPercent(): int
    {
        return $this->blockPercent;
    }

    // Stat getters (used in views and combat strategies)
    public function getStrength(): int
    {
        return $this->strength;
    }

    public function getInt(): int
    {
        return $this->intuition;
    }

    public function getAgility(): int
    {
        return $this->agility;
    }

    public function getMud(): int
    {
        return $this->wisdom;
    }

    public function getIntelligence(): int
    {
        return $this->intelligence;
    }

    public function getEndurance(): int
    {
        return $this->endurance;
    }

    public function getHpMax(): int
    {
        return $this->hpMax;
    }

    public function getMpMax(): int
    {
        return $this->mpMax;
    }

    public function getFreeStats(): int
    {
        return $this->freeStats;
    }

    public function getLeftHandMinDmg(): int
    {
        return $this->leftMinDmg;
    }

    public function getLeftHandMaxDmg(): int
    {
        return $this->leftMaxDmg;
    }

    public function getRightHandMinDmg(): int
    {
        return $this->rightMinDmg;
    }

    public function getRightHandMaxDmg(): int
    {
        return $this->rightMaxDmg;
    }

    /**
     * Returns all modifiers for a stat — for tooltip breakdown in UI.
     *
     * @return StatModifier[]
     */
    public function getBreakdown(string $stat): array
    {
        return array_values(array_filter($this->modifiers, fn ($m) => $m->stat === $stat));
    }
}
