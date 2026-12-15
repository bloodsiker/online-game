<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Seeder;

final class ComboCubeSeeder extends Seeder
{
    public function run(): void
    {
        if (ShareItem::query()->where('type', ShareItemType::COMBO_CUBE->value)->exists()) {
            return;
        }

        $item = new ShareItem;
        $item->setTranslations('name', ['ru' => 'Комбо-куб', 'uk' => 'Комбо-куб']);
        $item->setTranslations('description', [
            'ru' => 'В кубе девять ячеек. Поместите в него компоненты и попробуйте их преобразовать.',
            'uk' => 'У кубі дев’ять комірок. Помістіть у нього компоненти й спробуйте їх перетворити.',
        ]);
        $item->forceFill([
            'type' => ShareItemType::COMBO_CUBE,
            'rarity' => ItemRarity::COMMON,
            'image' => '/main/images/data/artifacts/kombokub_green.gif',
            'is_stackable' => false,
        ])->saveOrFail();
    }
}
