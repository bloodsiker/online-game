<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Application\UseCases;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerItemUseLimitState;
use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Blacksmith\Application\DTOs\BlacksmithActionResultDTO;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

class UpgradeItemRarity
{
    public function execute(
        User $user,
        int $structureId,
        int $itemId,
        string $expectedStructureType = Structure::TYPE_BLACKSMITH,
        ?ShareItemType $expectedItemType = null,
    ): BlacksmithActionResultDTO {
        return DB::transaction(function () use ($user, $structureId, $itemId, $expectedStructureType, $expectedItemType): BlacksmithActionResultDTO {
            $blacksmith = Structure::query()->whereKey($structureId)->lockForUpdate()->first();
            if ($blacksmith === null || $blacksmith->type !== $expectedStructureType) {
                return new BlacksmithActionResultDTO(false, 'Мастерская не найдена.');
            }
            if ((int) $blacksmith->location_id !== (int) $user->location_id) {
                return new BlacksmithActionResultDTO(false, 'Для апгрейда нужно находиться у нужного здания.');
            }

            $slot = Backpack::query()
                ->with(['item.itemInfo.rarityUpgradeTarget', 'item.itemInfo.rarityUpgradeMaterials'])
                ->where('user_id', $user->id)
                ->where('item_id', $itemId)
                ->lockForUpdate()
                ->first();

            if ($slot === null || $slot->equipped) {
                return new BlacksmithActionResultDTO(false, 'Предмет должен находиться в рюкзаке.');
            }

            $source = $slot->item->itemInfo;
            $target = $source->rarityUpgradeTarget;
            if ($expectedStructureType === Structure::TYPE_BLACKSMITH && $source->type === ShareItemType::TOOL) {
                return new BlacksmithActionResultDTO(false, 'Инструменты улучшаются в мастерской инструментов.');
            }
            if ($expectedItemType !== null && ($source->type !== $expectedItemType || $target?->type !== $expectedItemType)) {
                return new BlacksmithActionResultDTO(false, 'В этой мастерской можно улучшать только инструменты.');
            }
            if ($target === null) {
                return new BlacksmithActionResultDTO(false, 'Для этого предмета апгрейд не настроен.');
            }
            if ($target->type !== $source->type || $this->rarityRank($target->rarity) <= $this->rarityRank($source->rarity)) {
                return new BlacksmithActionResultDTO(false, 'Результат апгрейда должен быть предметом того же типа и более высокой редкости.');
            }

            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($lockedUser->money < $source->upgrade_gold_cost) {
                return new BlacksmithActionResultDTO(false, 'Недостаточно монет для апгрейда.');
            }

            // Улучшается одна штука: из стопки отделяем её в свою ячейку, остальные остаются прежними.
            $slot = $this->detachOne($slot);

            foreach ($source->rarityUpgradeMaterials as $material) {
                $excludeBackpackId = $material->id === $source->id ? $slot->id : null;
                if ($this->availableMaterialCount($user, $material->id, $excludeBackpackId) < (int) $material->pivot->count) {
                    return new BlacksmithActionResultDTO(false, sprintf('Не хватает материала «%s».', $material->name));
                }
            }

            foreach ($source->rarityUpgradeMaterials as $material) {
                $excludeBackpackId = $material->id === $source->id ? $slot->id : null;
                $this->consumeMaterial($user, $material->id, (int) $material->pivot->count, $excludeBackpackId);
            }

            if ($source->upgrade_gold_cost > 0) {
                $lockedUser->decrement('money', $source->upgrade_gold_cost);
            }

            $item = Item::query()->whereKey($slot->item_id)->lockForUpdate()->firstOrFail();
            $item->share_item_id = $target->id;
            $item->save();
            $this->mergeIntoExistingStack($user, $slot, $item, $target);
            $this->transferUseLimit((int) $user->player_id, $source, $target);

            return new BlacksmithActionResultDTO(true, sprintf('Апгрейд выполнен: «%s».', $target->name), true);
        });
    }

    /**
     * Откат использования (share_item_use_limits) переходит на улучшенный предмет:
     * апгрейд не должен давать лишнего использования в том же периоде (механизм Eternum).
     */
    private function transferUseLimit(int $playerId, ShareItem $source, ShareItem $target): void
    {
        $source->loadMissing('useLimit');
        $target->loadMissing('useLimit');
        if ($source->useLimit === null || $target->useLimit === null) {
            return;
        }

        $state = PlayerItemUseLimitState::query()
            ->where('player_id', $playerId)
            ->where('share_item_use_limit_id', $source->useLimit->id)
            ->first();
        if ($state === null) {
            return;
        }

        PlayerItemUseLimitState::query()->updateOrCreate(
            ['player_id' => $playerId, 'share_item_use_limit_id' => $target->useLimit->id],
            ['period_started_at' => $state->period_started_at, 'uses_count' => $state->uses_count],
        );
    }

    /**
     * Стопка (count > 1) делит один items.id на все штуки: апгрейд такого предмета
     * перекрашивал всю стопку. Отделяем одну штуку в новый предмет и ячейку.
     */
    private function detachOne(Backpack $slot): Backpack
    {
        if ((int) $slot->count <= 1) {
            return $slot;
        }

        $slot->decrement('count');

        $item = $slot->item->replicate();
        $item->save();

        $single = Backpack::create([
            'user_id' => $slot->user_id,
            'item_id' => $item->id,
            'count' => 1,
        ]);
        $single->setRelation('item', $item);

        return $single;
    }

    /** Стопочный результат кладём в уже имеющуюся стопку того же предмета. */
    private function mergeIntoExistingStack(User $user, Backpack $slot, Item $item, ShareItem $target): void
    {
        if (! $target->is_stackable) {
            return;
        }

        $stack = Backpack::query()
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', false)
            ->whereKeyNot($slot->id)
            ->whereHas('item', fn ($query) => $query->where('share_item_id', $target->id))
            ->lockForUpdate()
            ->first();
        if ($stack === null) {
            return;
        }

        $stack->increment('count', (int) $slot->count);
        $slot->delete();
        if (! $this->isItemReferencedElsewhere((int) $item->id)) {
            $item->delete();
        }
    }

    private function availableMaterialCount(User $user, int $shareItemId, ?int $excludeBackpackId = null): int
    {
        return (int) Backpack::query()
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', false)
            ->when($excludeBackpackId !== null, fn ($query) => $query->whereKeyNot($excludeBackpackId))
            ->whereHas('item', fn ($query) => $query->where('share_item_id', $shareItemId))
            ->lockForUpdate()
            ->sum('count');
    }

    private function rarityRank(ItemRarity $rarity): int
    {
        return array_search($rarity, ItemRarity::cases(), true);
    }

    private function consumeMaterial(User $user, int $shareItemId, int $quantity, ?int $excludeBackpackId = null): bool
    {
        $slots = Backpack::query()
            ->with('item')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', false)
            ->when($excludeBackpackId !== null, fn ($query) => $query->whereKeyNot($excludeBackpackId))
            ->whereHas('item', fn ($query) => $query->where('share_item_id', $shareItemId))
            ->lockForUpdate()
            ->get();

        if ($slots->sum('count') < $quantity) {
            return false;
        }

        foreach ($slots as $slot) {
            $take = min($quantity, (int) $slot->count);
            if ($take === 0) {
                continue;
            }
            if ($take === (int) $slot->count) {
                $item = $slot->item;
                $slot->delete();
                if (! $this->isItemReferencedElsewhere((int) $item->id)) {
                    $item->delete();
                }
            } else {
                $slot->decrement('count', $take);
            }
            $quantity -= $take;
            if ($quantity === 0) {
                break;
            }
        }

        return true;
    }

    /** Старые частичные переносы складов могли оставить один items.id сразу в нескольких ячейках. */
    private function isItemReferencedElsewhere(int $itemId): bool
    {
        return Backpack::query()->where('item_id', $itemId)->exists()
            || DB::table('warehouses')->where('item_id', $itemId)->exists()
            || DB::table('clan_warehouses')->where('item_id', $itemId)->exists();
    }
}
