<?php

declare(strict_types=1);

namespace App\Modules\Battle\Domain\Contracts;

use App\Modules\Share\Domain\Enums\Element;

/** Боец со стихией: одна атакующая стихия и сопротивления по каждой. Боец без интерфейса стихий не имеет. */
interface ElementalCombatant
{
    public function elementAttack(): ?Element;

    public function elementPower(): int;

    public function elementResist(Element $element): int;
}
