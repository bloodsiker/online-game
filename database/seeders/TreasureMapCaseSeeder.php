<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Seeder;

final class TreasureMapCaseSeeder extends Seeder
{
    public function run(): void
    {
        $name = 'Футляр для карт сокровищ';
        if (ShareItem::query()->where('type', ShareItemType::CONTAINER)->where('name->ru', $name)->exists()) {
            return;
        }

        $item = new ShareItem;
        $item->setTranslations('name', ['ru' => $name, 'uk' => 'Футляр для карт скарбів']);
        $item->setTranslations('description', [
            'ru' => 'Футляр для хранения готовых карт сокровищ.',
            'uk' => 'Футляр для зберігання готових карт скарбів.',
        ]);
        $item->forceFill([
            'type' => ShareItemType::CONTAINER,
            'rarity' => ItemRarity::COMMON,
            'image' => '/img/bank_stock/ev_dec_card_box.gif',
            'container_capacity' => 50,
            'is_give' => true,
            'is_clan_warehouse_allowed' => true,
            'container_allowed_types' => [ShareItemType::TREASURE_MAP->value],
        ])->save();
    }
}
