<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services;

use App\Modules\Battle\Application\DTOs\FightHitDTO;

/** Цветная пометка надбавки стихии в строке лога. Урон надбавки уже входит в общий урон удара. */
final class ElementalHitText
{
    public static function for(FightHitDTO $hit): string
    {
        $element = $hit->getElement();
        if ($element === null || $hit->getElementalDamage() <= 0) {
            return '';
        }

        return sprintf(
            ' <span style="color:%s">(%s)</span>',
            $element->color(),
            __('+:n урона :element', ['n' => $hit->getElementalDamage(), 'element' => $element->damageLabel()]),
        );
    }
}
