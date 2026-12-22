<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Infrastructure\Persistence;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Share\Domain\Enums\RecipeUnlockType;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Blacksmith\Domain\Contracts\BlacksmithReadRepository;
use App\Modules\Structure\Blacksmith\Domain\Enums\UpgradeScrollType;
use App\Modules\Structure\Blacksmith\Domain\Services\RuneService;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentBlacksmithReadRepository implements BlacksmithReadRepository
{
    public function findStructureOrFail(int $id): Structure
    {
        return Structure::findOrFail($id);
    }

    public function findCrystalOrFail(): ShareItem
    {
        // id=23 — «Свиток защиты» (отдельный предмет для Заточки), Кристалл — id=26
        return ShareItem::findOrFail(26);
    }

    public function getCraftRecipes(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->join('share_recipes', 'share_recipes.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('share_items.type', ShareItemType::RECIPE->value)
            ->where('share_recipes.unlock_type', RecipeUnlockType::SINGLE_USE->value)
            ->orderByRaw('share_recipes.sort_order = 0')->orderBy('share_recipes.sort_order')->orderBy('share_recipes.id')->orderBy('backpacks.id')
            ->get();
    }

    public function getResourceCounts(User $user): array
    {
        return DB::table('share_items')
            ->select(['share_items.id', 'backpacks.count'])
            ->join('items', 'items.share_item_id', '=', 'share_items.id')
            ->join('backpacks', 'backpacks.item_id', '=', 'items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->whereIn('share_items.type', ShareItemType::values(ShareItemType::gatheringResources()))
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'count' => $item->count,
            ])
            ->toArray();
    }

    public function getBreakableItems(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->whereIn('share_items.type', [ShareItemType::WEAPON->value, ShareItemType::SHIELD->value, ShareItemType::ARMOR->value])
            ->get();
    }

    public function getUpgradeableItems(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->whereIn('share_items.type', [
                ShareItemType::WEAPON->value,
                ShareItemType::SHIELD->value,
                ...ShareItemType::values(ShareItemType::armorTypes()),
            ])
            ->get();
    }

    public function getOwnedItemsByName(User $user, string $name): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->where('share_items.name->ru', $name)
            ->where('share_items.type', ShareItemType::MISC->value)
            ->get();
    }

    public function getBaseScrolls(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->where('share_items.type', ShareItemType::SCROLL->value)
            ->whereIn('share_items.upgrade_scroll_type', array_map(
                static fn (UpgradeScrollType $type): string => $type->value,
                UpgradeScrollType::baseTypes(),
            ))
            ->get();
    }

    public function getBonusScrolls(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->where('share_items.type', ShareItemType::SCROLL->value)
            ->whereIn('share_items.upgrade_scroll_type', [
                UpgradeScrollType::PROTECTION->value,
                UpgradeScrollType::STABILIZER->value,
                UpgradeScrollType::LUCKY->value,
            ])
            ->get();
    }

    public function getSocketableItems(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item', 'item.gems'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->whereIn('share_items.type', [
                ShareItemType::WEAPON->value,
                ShareItemType::SHIELD->value,
                ...ShareItemType::values(ShareItemType::armorTypes()),
            ])
            ->get();
    }

    public function getGems(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->where('share_items.type', ShareItemType::GEM->value)
            ->get();
    }

    public function getMounts(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->where('share_items.type', ShareItemType::MOUNT->value)
            ->get();
    }

    public function getImbueableItems(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item', 'item.runes'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->whereIn('share_items.type', RuneService::imbueableTypes())
            ->get();
    }

    public function getRunes(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->where('share_items.type', ShareItemType::RUNE->value)
            ->get();
    }

    public function getRuneKeys(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->where('share_items.type', ShareItemType::RUNE_KEY->value)
            ->get();
    }

    public function getElementItems(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item', 'item.elementResists'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->whereIn('share_items.type', [
                ShareItemType::WEAPON->value,
                ...ShareItemType::values(ShareItemType::elementResistTypes()),
            ])
            ->get();
    }

    public function getElementStones(User $user): Collection
    {
        return Backpack::select('backpacks.*')
            ->with(['item'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('backpacks.equipped', 0)
            ->where('share_items.type', ShareItemType::ELEMENT_STONE->value)
            ->get();
    }
}
