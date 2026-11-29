<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Seeder;

final class MushroomBasketSeeder extends Seeder
{
    public function run(): void
    {
        $name = 'Лукошко для грибов';
        if (ShareItem::query()->where('type', ShareItemType::CONTAINER)->where('name->ru', $name)->exists()) {
            return;
        }

        $item = new ShareItem;
        $item->setTranslations('name', ['ru' => $name, 'uk' => 'Козубок для грибів']);
        $item->setTranslations('description', [
            'ru' => 'Плетёное лукошко из ивовой лозы, пропахшее мхом и утренней росой. Бережно хранит лесные грибы — ни один не помнётся по дороге домой.',
            'uk' => 'Плетений козубок із вербової лози, що пахне мохом і ранковою росою. Дбайливо зберігає лісові гриби — жоден не зімнеться дорогою додому.',
        ]);
        $item->forceFill([
            'type' => ShareItemType::CONTAINER,
            'rarity' => ItemRarity::COMMON,
            'image' => '/img/bank_stock/ev_dec_card_box.gif',
            'container_capacity' => 20,
            'is_give' => true,
            'is_clan_warehouse_allowed' => true,
            'container_allowed_types' => [ShareItemType::MUSHROOM->value],
        ])->save();
    }
}
