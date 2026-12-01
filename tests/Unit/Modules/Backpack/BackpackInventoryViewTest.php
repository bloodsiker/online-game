<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Backpack;

use App\Modules\Backpack\Domain\DTO\BackpackDTO;
use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Presentation\ViewData\BackpackPageData;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class BackpackInventoryViewTest extends TestCase
{
    public function test_large_categories_keep_separate_lists_and_item_actions(): void
    {
        $weapons = new Collection;
        for ($id = 1; $id <= 120; $id++) {
            $weapons->push($this->backpackItem($id, 'weapon'));
        }
        $shield = $this->backpackItem(121, 'shield');
        $food = $this->backpackItem(122, 'eat');
        $cargo = $this->backpackItem(123, 'trade_goods', 5);
        $data = new BackpackDTO(
            backpack: new Collection,
            items: new Collection([
                'weapon' => $weapons,
                'shield' => new Collection([$shield]),
                'eat' => new Collection([$food]),
                'trade_goods' => new Collection([$cargo]),
            ]),
            countItems: 123,
            group: 'main',
        );

        $sections = $this->page($data)['sections'];

        $this->assertSame(['equipment', 'food', 'trade_goods'], array_column($sections, 'id'));
        $this->assertCount(121, $sections[0]['items']);
        $this->assertCount(1, $sections[1]['items']);
        $this->assertSame(123, count(array_merge(...array_column($sections, 'items'))));
        $this->assertSame(route('items.put_on', 1), $sections[0]['items'][0]['actions']['equip']);
        $this->assertSame(route('items.use', 122), $sections[1]['items'][0]['actions']['use']);
        $this->assertSame(5, $sections[2]['items'][0]['count']);
        $this->assertArrayNotHasKey('use', $sections[2]['items'][0]['actions']);
    }

    public function test_artifacts_distinguish_equipment_from_consumables(): void
    {
        $artifact = $this->backpackItem(124, 'artifact');
        $consumable = $this->backpackItem(125, 'artifact');
        $consumable->item->itemInfo->count_use = 1;
        $data = new BackpackDTO(
            backpack: new Collection([$artifact, $consumable]),
            items: new Collection,
            countItems: 2,
            group: 'artifact',
        );

        $section = $this->page($data)['sections'][0];
        $this->assertNull($section['title']);
        $this->assertSame(route('items.put_on', 124), $section['items'][0]['actions']['equip']);
        $this->assertArrayNotHasKey('use', $section['items'][0]['actions']);
        $this->assertSame(route('items.use', 125), $section['items'][1]['actions']['use']);
        $this->assertArrayNotHasKey('equip', $section['items'][1]['actions']);
    }

    private function page(BackpackDTO $data): array
    {
        $user = new class
        {
            public int $money = 0;

            public int $diamond = 0;

            public function getBagCount(): int
            {
                return 200;
            }
        };

        return (new BackpackPageData)->make([
            'data' => $data, 'user' => $user, 'tooltips' => [], 'debuffTargets' => [],
            'teleportUseKeyItemIds' => [], 'droppableItemIds' => [], 'debuffTargetItemIds' => [],
            'renameItemIds' => [], 'changeRaceItemIds' => [], 'changeAvatarItemIds' => [],
            'bulkUseItemIds' => [], 'learnableRecipeItemIds' => [], 'lockedChestItemIds' => [],
        ]);
    }

    private function backpackItem(int $id, string $type, int $count = 1): Backpack
    {
        $shareItem = new ShareItem;
        $shareItem->id = $id;
        $shareItem->type = $type;
        $shareItem->name = 'Item '.$id;
        $shareItem->count_use = 0;

        $item = new Item;
        $item->id = $id;
        $item->share_item_id = $id;
        $item->setRelation('itemInfo', $shareItem);

        $backpack = new Backpack;
        $backpack->id = $id;
        $backpack->count = $count;
        $backpack->setRelation('item', $item);

        return $backpack;
    }
}
