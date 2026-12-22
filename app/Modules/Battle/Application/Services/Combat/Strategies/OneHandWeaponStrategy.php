<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat\Strategies;

use App\Modules\Battle\Application\Services\Combat\HitCalculator;
use App\Modules\Battle\Domain\Contracts\FightHitInterface;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerEquipment;
use App\Modules\Share\Domain\Enums\ShareItemType;

class OneHandWeaponStrategy implements AttackStrategyInterface
{
    public function __construct(
        private HitCalculator $hitCalc,
        private FightHitInterface $player,
        private FightHitInterface $monster,
        private PlayerEquipment $equip,
        private int $weaponSkillLevel = 0,
    ) {}

    public function getHits(): array
    {
        $itemInfoLeft = $this->equip->handLeft instanceof Item
            && $this->equip->handLeft->itemInfo->type === ShareItemType::WEAPON;
        $activeWeapon = $itemInfoLeft ? $this->equip->handLeft : $this->equip->handRight;

        $min = $itemInfoLeft
            ? $this->player->getLeftHandMinDmg()
            : $this->player->getRightHandMinDmg();

        $max = $itemInfoLeft
            ? $this->player->getLeftHandMaxDmg()
            : $this->player->getRightHandMaxDmg();

        $roll = fn () => $this->hitCalc->hit($this->player, $this->monster, $min, $max, $this->weaponSkillLevel, handSide: $itemInfoLeft ? 'left' : 'right');
        $hit = $roll()->setReroll($roll);

        return [
            $hit
                ->setWeaponName($activeWeapon->itemInfo->name)
                ->setSkill($activeWeapon->itemInfo->skill)
                ->setWeapon($activeWeapon->itemInfo)
                ->setHandSide($itemInfoLeft ? 'left' : 'right'),
        ];
    }
}
