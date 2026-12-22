<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Player;

use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemElementResist;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Domain\Services\PlayerElementSheet;
use App\Modules\Share\Domain\Enums\Element;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

final class PlayerElementSheetTest extends TestCase
{
    public function test_attack_from_strongest_weapon_and_resists_summed_over_armor_and_shield(): void
    {
        $sheet = new StatSheet;
        (new PlayerElementSheet)->apply($sheet, $this->item('weapon', element: 'water', value: 40), $this->item('weapon', element: 'fire', value: 80), [
            $this->item('helmet', resists: ['fire' => 30]),
            $this->item('cloak', resists: ['fire' => 20, 'dark' => 10]),
            $this->item('gloves', resists: ['fire' => 60]),
            null,
        ]);

        $this->assertSame(Element::FIRE, $sheet->elementAttack());
        $this->assertSame(80, $sheet->elementPower());
        $this->assertSame([Element::WATER, 40], $sheet->elementForHand('left'));
        $this->assertSame([Element::FIRE, 80], $sheet->elementForHand('right'));
        $this->assertSame([Element::FIRE, 80], $sheet->elementForHand(null));
        $this->assertSame(50, $sheet->elementResist(Element::FIRE));
        $this->assertSame(10, $sheet->elementResist(Element::DARK));
        $this->assertSame(0, $sheet->elementResist(Element::WATER));
    }

    public function test_equal_weapons_keep_the_first_hand_and_no_weapon_means_no_attack(): void
    {
        $sheet = new StatSheet;
        (new PlayerElementSheet)->apply($sheet, $this->item('weapon', element: 'earth', value: 50), $this->item('weapon', element: 'air', value: 50), []);
        $this->assertSame(Element::EARTH, $sheet->elementAttack());

        $empty = new StatSheet;
        (new PlayerElementSheet)->apply($empty, $this->item('weapon'), null, []);
        $this->assertNull($empty->elementAttack());
        $this->assertSame(0, $empty->elementPower());
        $this->assertSame([null, 0], $empty->elementForHand('left'));
    }

    public function test_one_fire_weapon_and_one_plain_weapon_give_fire_only_to_the_fire_hand(): void
    {
        $sheet = new StatSheet;
        (new PlayerElementSheet)->apply($sheet, $this->item('weapon', element: 'fire', value: 150), $this->item('weapon'), []);

        $this->assertSame([Element::FIRE, 150], $sheet->elementForHand('left'));
        $this->assertSame([null, 0], $sheet->elementForHand('right'));
    }

    public function test_shield_in_hand_adds_resist(): void
    {
        $sheet = new StatSheet;
        (new PlayerElementSheet)->apply($sheet, $this->item('weapon'), $this->item('shield', resists: ['dark' => 5]), [$this->item('helmet', resists: ['dark' => 10])]);

        $this->assertSame(15, $sheet->elementResist(Element::DARK));
    }

    public function test_monster_element_requires_power(): void
    {
        $monster = new Monster(['element' => 'fire', 'element_power' => 150, 'element_resists' => ['water' => 40]]);
        $this->assertSame(Element::FIRE, $monster->elementAttack());
        $this->assertSame(150, $monster->elementPower());
        $this->assertSame(40, $monster->elementResist(Element::WATER));
        $this->assertSame(0, $monster->elementResist(Element::DARK));

        $this->assertNull((new Monster(['element' => 'fire', 'element_power' => 0]))->elementAttack());
    }

    /** @param array<string, int> $resists */
    private function item(string $type, ?string $element = null, int $value = 0, array $resists = []): Item
    {
        $info = new ShareItem;
        $info->type = $type;

        $item = new Item;
        $item->element = $element;
        $item->element_value = $value;
        $item->setRelation('itemInfo', $info);
        $item->setRelation('elementResists', new Collection(array_map(
            static fn (string $key, int $amount): ItemElementResist => new ItemElementResist(['element' => $key, 'value' => $amount]),
            array_keys($resists),
            $resists,
        )));

        return $item;
    }
}
