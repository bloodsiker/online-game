<?php

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Domain\Contracts\ElementalCombatant;
use App\Modules\Battle\Domain\Contracts\FightHitInterface;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Battle\Domain\Enums\CombatClass;
use App\Modules\Battle\Domain\Services\ElementalDamage;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Domain\Services\PlayerStatFormulas;

readonly class HitCalculator
{
    /** Базовый шанс уворота/крита при равных статах, % */
    private const BASE_CHANCE = 5.0;

    /** Нижний порог шанса: отставание в статах не обнуляет уворот/крит полностью */
    private const MIN_CHANCE = 5.0;

    /** Максимальная прибавка к базовому шансу от перевеса стат, % (потолок = 5 + 70 = 75%) */
    private const MAX_STAT_BONUS = 70.0;

    /**
     * Уровень, на котором калиброваны константы: K шансов и знаменатель брони
     * масштабируются от среднего уровня бойцов относительно этого якоря,
     * иначе на высоких уровнях шансы прилипают к потолку, а броня растёт бесконечно.
     */
    private const REFERENCE_LEVEL = 12.0;

    /** Константа смягчения шансов на референсном уровне (перевес K даёт половину прибавки) */
    private const SOFTCAP_K = 55.0;

    /** Знаменатель формулы брони на референсном уровне: митигция = A/(A+armor) */
    private const ARMOR_CONSTANT = 220.0;

    /** Контра «Танк > Уворот»: максимальное срезание шанса уворота (при чистом танке) */
    private const DODGE_COUNTER = 0.27;

    /** Контра «Уворот > Крит»: максимальное срезание шанса крита (при чистом увороте) */
    private const CRIT_COUNTER = 0.05;

    /** Контра «Крит > Танк»: максимальное пробитие брони на крите (при чистом крите) */
    private const ARMOR_PIERCE = 0.92;

    /** Знаменатель мягкого роста физического урона от уровня владения оружием. */
    private const WEAPON_SKILL_SOFTCAP = 300.0;

    public function __construct(
        private RandomizerInterface $random,
    ) {}

    public function hit(
        FightHitInterface $attacker,
        FightHitInterface $defender,
        int $min,
        int $max,
        int $weaponSkillLevel = 0,
        bool $canDodge = true,
        ?string $handSide = null,
    ): FightHitDTO {
        $dto = new FightHitDTO;

        if ($canDodge && $this->isDodge($attacker, $defender)) {
            return $dto->setDodge(true);
        }

        $damage = $this->random->between(min($min, $max), max($min, $max));
        $damage = (int) round($damage * self::weaponSkillMultiplier($weaponSkillLevel));
        $isCrit = $this->isCritical($attacker, $defender);
        // Урон без крита — от него считается надбавка стихии, чтобы стихия не умножала крит.
        $baseDamage = $damage;

        if ($isCrit) {
            $dto->setCritical(true);
            $critDamage = $this->effectiveCritDamage($attacker);
            // Стойкость защитника-игрока срезает надбавку крита
            if ($defender instanceof StatSheet && $defender->critResist > 0) {
                $critDamage = PlayerStatFormulas::resistedCritDamage($critDamage, $defender->critResist);
            }
            $damage = (int) round($damage * $critDamage / 100);
        }

        $armorConstant = self::ARMOR_CONSTANT * self::armorLevelScale($attacker->getLevel(), $defender->getLevel());
        $final = $damage * ($armorConstant / ($armorConstant + $this->effectiveArmor($attacker, $defender, $isCrit)));
        $final = max(1, (int) round($final));
        $dto->setArmorAbsorbed(max(0, $damage - $final));
        $elementBase = $isCrit
            ? max(1, (int) round($baseDamage * ($armorConstant / ($armorConstant + $this->effectiveArmor($attacker, $defender, false)))))
            : $final;
        $final += self::elementalBonus($attacker, $defender, $elementBase, $dto, $handSide);

        [$final, $reflected, $blocked] = $this->applyShieldBlock($defender, $final);

        return $dto->setDamage($final)->setReflectedDamage($reflected)->setBlocked($blocked);
    }

    /**
     * Надбавка стихии атакующего от урона после брони без крита (крит стихию не усиливает). Сама надбавка бронёй не режется,
     * её срезает только сопротивление цели этой же стихии. $handSide — рука удара игрока ('left'/'right').
     */
    public static function elementalBonus(FightHitInterface $attacker, FightHitInterface $defender, int $damage, FightHitDTO $dto, ?string $handSide = null): int
    {
        if (! $attacker instanceof ElementalCombatant) {
            return 0;
        }
        // У игрока удар рукой несёт стихию только оружия в этой руке, а не лучшую из двух.
        [$element, $power] = $attacker instanceof StatSheet
            ? $attacker->elementForHand($handSide)
            : [$attacker->elementAttack(), $attacker->elementPower()];
        if ($element === null) {
            return 0;
        }
        $resist = $defender instanceof ElementalCombatant ? $defender->elementResist($element) : 0;
        $bonus = ElementalDamage::bonus($damage, $power, $resist);
        if ($bonus > 0) {
            $dto->setElementalDamage($bonus)->setElement($element);
        }

        return $bonus;
    }

    /** H=0 → ×1, H=300 → ×1.5, H=1000 → ×1.77. */
    public static function weaponSkillMultiplier(int $level): float
    {
        $level = max(0, $level);

        return 1 + ($level / ($level + self::WEAPON_SKILL_SOFTCAP));
    }

    /**
     * Блок щитом защитника: с шансом getBlockChance() часть входящего урона
     * (flat + percent от урона) гасится ПОЛНОСТЬЮ и в том же объёме
     * отражается атакующему — см. StarterEquipmentSeeder / обсуждение баланса щита.
     *
     * @return array{0: int, 1: int, 2: bool} [итоговый урон защитнику, отражённый урон атакующему, сработал ли блок]
     */
    private function applyShieldBlock(FightHitInterface $defender, int $damage): array
    {
        if ($defender->getBlockChance() <= 0 || ! $this->random->chance((float) $defender->getBlockChance())) {
            return [$damage, 0, false];
        }

        // Не даём блоку срезать урон до 0 — хотя бы 1 всегда проходит
        $absorbed = min($damage - 1, $defender->getBlockFlat() + (int) round($damage * $defender->getBlockPercent() / 100));

        return [$damage - $absorbed, $absorbed, true];
    }

    /**
     * Масштаб констант от среднего уровня сторон: на 12 уровне ×1,
     * дальше пропорционально — сохраняет форму кривых на любом уровне.
     */
    /**
     * Та же формула брони, что и у обычного удара (A/(A+armor), A растёт с уровнем), но без крита/пробития —
     * для урона, который приходит не через hit(): механики боссов (высасывание, массовая атака, взрыв).
     */
    public static function mitigateByArmor(int $damage, float $armor, int $attackerLevel, int $defenderLevel): int
    {
        $armorConstant = self::ARMOR_CONSTANT * self::armorLevelScale($attackerLevel, $defenderLevel);

        return max(1, (int) round($damage * ($armorConstant / ($armorConstant + max(0.0, $armor)))));
    }

    /**
     * Масштаб константы брони от среднего уровня сторон. Растёт медленнее, чем у шансов уворота/крита
     * (корень вместо линии), чтобы броня на высоких уровнях не обесценивалась.
     */
    public static function armorLevelScale(int $attackerLevel, int $defenderLevel): float
    {
        return max(1.0, sqrt((($attackerLevel + $defenderLevel) / 2) / self::REFERENCE_LEVEL));
    }

    /** Доля урона (0..1), которую броня гасит против атакующего заданного уровня; для подсказок в интерфейсе. */
    public static function armorMitigation(float $armor, int $attackerLevel, int $defenderLevel): float
    {
        $armorConstant = self::ARMOR_CONSTANT * self::armorLevelScale($attackerLevel, $defenderLevel);

        return max(0.0, $armor) / ($armorConstant + max(0.0, $armor));
    }

    private function levelScale(FightHitInterface $attacker, FightHitInterface $defender): float
    {
        $avgLevel = ($attacker->getLevel() + $defender->getLevel()) / 2;

        return max(1.0, $avgLevel / self::REFERENCE_LEVEL);
    }

    /**
     * Выраженность класса сверх «универсальной» трети: у ровного билда контры
     * нулевые, у чистого (~0.9 доли) — почти максимальные. Без вычитания базы
     * универсал получал бы понемногу от всех трёх контр сразу.
     */
    private function classShareAboveBaseline(FightHitInterface $fighter, CombatClass $class): float
    {
        return max(0.0, ($fighter->getClassShare($class) - 1 / 3) / (2 / 3));
    }

    /**
     * Крит > Танк: критовость атакующего пробивает броню на крите.
     */
    private function effectiveArmor(FightHitInterface $attacker, FightHitInterface $defender, bool $isCrit): float
    {
        $armor = (float) $defender->getArmor();

        // Пассивка «Пробивание брони» (руна/оружие игрока): всегда, независимо от крита
        if ($attacker instanceof StatSheet && $attacker->armorPierce > 0) {
            $armor *= 1 - $attacker->armorPierce;
        }

        if (! $isCrit) {
            return $armor;
        }

        $pierce = self::ARMOR_PIERCE * $this->classShareAboveBaseline($attacker, CombatClass::TANK->beatenBy());

        return $armor * (1 - $pierce);
    }

    /** Физический критурон с мягким потолком: 175% → асимптотически к 300%. */
    private function effectiveCritDamage(FightHitInterface $attacker): float
    {
        return PlayerStatFormulas::effectiveCritDamage($attacker->getCritDamage());
    }

    /**
     * Танк > Уворот: танковость атакующего продавливает уворот защитника.
     */
    private function isDodge(FightHitInterface $attacker, FightHitInterface $defender): bool
    {
        // Меткость атакующего-игрока вычитается из уворота цели
        $defenderDodge = $defender->getDodge();
        if ($attacker instanceof StatSheet && $attacker->accuracy > 0) {
            $defenderDodge = max(0, $defenderDodge - $attacker->accuracy);
        }
        $chance = $this->statChance($defenderDodge, $attacker->getDodge(), $this->levelScale($attacker, $defender));

        $reduction = self::DODGE_COUNTER * $this->classShareAboveBaseline($attacker, CombatClass::DODGE->beatenBy());
        $chance *= 1 - $reduction;

        // Туман: противник уворачивается от ударов игрока чаще (свой уворот и крит игроку снижает дебафф «Туман»)
        if ($attacker instanceof StatSheet && $attacker->weatherChanceFactor < 1.0) {
            $chance *= 2 - $attacker->weatherChanceFactor;
        }

        return $this->random->chance($chance);
    }

    /**
     * Уворот > Крит: уворотливость защитника сбивает прицел атакующего.
     */
    private function isCritical(FightHitInterface $attacker, FightHitInterface $defender): bool
    {
        $chance = $this->statChance($attacker->getCritical(), $defender->getCritical(), $this->levelScale($attacker, $defender));

        $reduction = self::CRIT_COUNTER * $this->classShareAboveBaseline($defender, CombatClass::CRIT->beatenBy());
        $chance *= 1 - $reduction;

        return $this->random->chance($chance);
    }

    /**
     * Шанс от перевеса стат с убывающей отдачей и мягким потолком:
     * равные статы → 5%; перевес K(уровень) → 40%; асимптотически к 75%.
     * Отставание плавно уводит шанс к нижнему порогу 5%, но не в ноль.
     */
    private function statChance(int $attackStat, int $counterStat, float $levelScale): float
    {
        $delta = (float) ($attackStat - $counterStat);
        $k = self::SOFTCAP_K * $levelScale;
        $bonus = self::MAX_STAT_BONUS * $delta / (abs($delta) + $k);

        return max(self::MIN_CHANCE, self::BASE_CHANCE + $bonus);
    }
}
