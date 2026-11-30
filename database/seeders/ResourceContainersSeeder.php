<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Seeder;

final class ResourceContainersSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->containers() as $container) {
            if (ShareItem::query()->where('type', ShareItemType::CONTAINER)->where('name->ru', $container['name']['ru'])->exists()) {
                continue;
            }

            $item = new ShareItem;
            $item->setTranslations('name', $container['name']);
            $item->setTranslations('description', $container['description']);
            $item->forceFill([
                'type' => ShareItemType::CONTAINER,
                'rarity' => ItemRarity::COMMON,
                'image' => '/img/bank_stock/ev_dec_card_box.gif',
                'is_give' => true,
                'is_clan_warehouse_allowed' => true,
                'container_capacity' => 20,
                'container_allowed_types' => [$container['type']->value],
            ])->save();
        }
    }

    /** @return list<array{type: ShareItemType, name: array<string, string>, description: array<string, string>}> */
    private function containers(): array
    {
        return [
            [
                'type' => ShareItemType::PLANT,
                'name' => ['ru' => 'Короб травника', 'uk' => 'Короб травника'],
                'description' => [
                    'ru' => 'Берестяной короб с мягкой подстилкой из мха. Травы и цветы в нём не вянут и хранят свой аромат.',
                    'uk' => 'Берестяний короб із м\'якою підстилкою з моху. Трави й квіти в ньому не в\'януть і зберігають свій аромат.',
                ],
            ],
            [
                'type' => ShareItemType::PRECIOUS_GEM,
                'name' => ['ru' => 'Мешочек самоцветов', 'uk' => 'Мішечок самоцвітів'],
                'description' => [
                    'ru' => 'Прочный замшевый мешочек, стянутый шнурком. Камни в нём не стучат друг о друга и не теряют блеска.',
                    'uk' => 'Міцний замшевий мішечок, затягнутий шнурком. Камені в ньому не стукаються одне об одного й не втрачають блиску.',
                ],
            ],
            [
                'type' => ShareItemType::WOOD,
                'name' => ['ru' => 'Вязанка лесоруба', 'uk' => 'В\'язка лісоруба'],
                'description' => [
                    'ru' => 'Крепкая вязанка, перехваченная кожаными ремнями. Пахнет смолой и свежей стружкой — брёвна и жерди не рассыплются по дороге.',
                    'uk' => 'Міцна в\'язка, перехоплена шкіряними ременями. Пахне смолою й свіжою стружкою — колоди й жердини не розсиплються дорогою.',
                ],
            ],
        ];
    }
}
