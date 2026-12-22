<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\ElementalHitText;
use App\Modules\Share\Domain\Enums\Element;
use Tests\TestCase;

final class ElementalHitTextTest extends TestCase
{
    public function test_text_only_when_bonus_present(): void
    {
        $this->assertSame('', ElementalHitText::for(new FightHitDTO));

        $hit = (new FightHitDTO)->setElementalDamage(12)->setElement(Element::FIRE);
        $this->assertSame(' <span style="color:#D2491E">(+12 урона огнём)</span>', ElementalHitText::for($hit));
    }
}
