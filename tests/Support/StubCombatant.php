<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Battle\Domain\Contracts\ElementalCombatant;
use App\Modules\Battle\Domain\Contracts\FightHitInterface;
use App\Modules\Battle\Domain\Enums\CombatClass;
use App\Modules\Share\Domain\Enums\Element;

final class StubCombatant implements ElementalCombatant, FightHitInterface
{
    public function __construct(
        private int $level = 12,
        private int $intelligence = 0,
        private int $magicAttack = 0,
        private int $magicResistance = 0,
        private int $magicCriticalChance = 0,
        private int $critDamage = 175,
        private int $magicCritDamage = 175,
        private ?Element $element = null,
        private int $elementPower = 0,
        /** @var array<string, int> */
        private array $elementResists = [],
    ) {}

    public function elementAttack(): ?Element
    {
        return $this->element;
    }

    public function elementPower(): int
    {
        return $this->element === null ? 0 : $this->elementPower;
    }

    public function elementResist(Element $element): int
    {
        return (int) ($this->elementResists[$element->value] ?? 0);
    }

    public function getCritical(): int
    {
        return 0;
    }

    public function getDodge(): int
    {
        return 0;
    }

    public function getArmor(): int
    {
        return 0;
    }

    public function getCombatClass(): CombatClass
    {
        return CombatClass::TANK;
    }

    public function getClassShare(CombatClass $class): float
    {
        return 1 / 3;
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
        return 0;
    }

    public function getBlockFlat(): int
    {
        return 0;
    }

    public function getBlockPercent(): int
    {
        return 0;
    }

    public function getIntelligence(): int
    {
        return $this->intelligence;
    }

    public function getMagicResistance(): int
    {
        return $this->magicResistance;
    }

    public function getMagicDamagePercent(): int
    {
        return 0;
    }

    public function getMagicAttack(): int
    {
        return $this->magicAttack;
    }

    public function getMagicCriticalChance(): int
    {
        return $this->magicCriticalChance;
    }
}
