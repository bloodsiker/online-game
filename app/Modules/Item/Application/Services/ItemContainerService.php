<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Item\Domain\Services\ItemStackSplitter;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemContainerEntry;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerSlot;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\TreasureHunt\Infrastructure\Persistence\Models\TreasureHunt;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ItemContainerService
{
    public function __construct(private BackpackService $backpack) {}

    public function contents(User $user, int $containerId): array
    {
        $container = $this->ownedContainer($user, $containerId);
        $types = $container->itemInfo->container_allowed_types ?? [];

        return [
            'container' => $container,
            'entries' => $this->contentsQuery($containerId)->with('item.treasureHunt.targetMap')->orderBy('id')->get(),
            'candidates' => $container->expires_at === null
                ? Backpack::query()->where('user_id', $user->id)->where('equipped', 0)->where('count', '>', 0)
                    ->whereHas('item', fn (Builder $query) => $this->unexpired($query)
                        ->whereHas('itemInfo', fn (Builder $catalog) => $catalog->whereIn('type', $types)))
                    ->with('item.treasureHunt.targetMap')->orderBy('sort_order')->orderBy('id')->get()
                : collect(),
        ];
    }

    public function deposit(User $user, int $containerId, int $itemId, int $quantity): bool
    {
        return DB::transaction(function () use ($user, $containerId, $itemId, $quantity): bool {
            $user = User::without('player')->lockForUpdate()->findOrFail($user->id);
            $container = $this->ownedContainer($user, $containerId, forUpdate: true);
            $this->require($container->expires_at === null, 'temporary_container');
            $slot = Backpack::query()->where('user_id', $user->id)->where('item_id', $itemId)
                ->where('equipped', 0)->lockForUpdate()->first();
            abort_if($slot === null, 404);

            $item = $this->unexpired(Item::query())->lockForUpdate()->findOrFail($itemId);
            $type = $item->itemInfo->type;
            $this->require($type->canBePacked() && in_array($type->value, $container->itemInfo->container_allowed_types ?? [], true), 'wrong_type');
            $this->require($quantity > 0 && $quantity <= $slot->count, 'invalid_quantity');
            $stack = $type === ShareItemType::TREASURE_MAP ? null : $this->matchingStack($containerId, $item);
            $this->require($stack !== null || $this->contentsQuery($containerId)->count() < $container->itemInfo->container_capacity, 'container_full');

            if ($type === ShareItemType::TREASURE_MAP) {
                $hunt = $item->treasureHunt()->lockForUpdate()->first();
                $this->require($quantity === 1 && (int) $slot->count === 1, 'invalid_quantity');
                $this->require($hunt?->expires_at === null || ! $hunt->expires_at->isFuture(), 'search_active');
            }

            $removed = $quantity === (int) $slot->count;
            if ($stack !== null) {
                $stack->increment('count', $quantity);
                if (! $removed) {
                    $slot->decrement('count', $quantity);

                    return false;
                }
                $slot->delete();
                $slotted = PlayerSlot::query()->where('player_id', $user->player_id)
                    ->where('entity_type', 'item')->where('entity_id', $item->id)->delete() > 0;
                $item->delete();

                return $slotted;
            }
            if ($removed) {
                $slot->delete();
            } else {
                $slot->decrement('count', $quantity);
                $item = ItemStackSplitter::copy($item);
            }

            ItemContainerEntry::create(['container_item_id' => $containerId, 'item_id' => $item->id, 'count' => $quantity]);

            return $removed && PlayerSlot::query()->where('player_id', $user->player_id)
                ->where('entity_type', 'item')->where('entity_id', $item->id)->delete() > 0;
        }, attempts: 3);
    }

    public function withdraw(User $user, int $containerId, int $itemId, int $quantity): void
    {
        DB::transaction(function () use ($user, $containerId, $itemId, $quantity): void {
            $user = User::without('player')->lockForUpdate()->findOrFail($user->id);
            $this->ownedContainer($user, $containerId, forUpdate: true);
            $entry = $this->contentsQuery($containerId)->where('item_id', $itemId)->lockForUpdate()->firstOrFail();
            $item = $this->unexpired(Item::query())->lockForUpdate()->findOrFail($itemId);

            $this->require($quantity > 0 && $quantity <= $entry->count, 'invalid_quantity');
            if ($item->itemInfo->type === ShareItemType::TREASURE_MAP) {
                $this->require($quantity === 1 && $entry->count === 1, 'invalid_quantity');
                if ($item->treasureHunt?->activated_at !== null) {
                    $this->require(! TreasureHunt::query()->activeInBackpack($user->id)->exists(), 'another_active_map');
                }
            }
            $stack = $this->isPlain($item) ? Backpack::query()->where('user_id', $user->id)->where('equipped', 0)
                ->whereHas('item', fn (Builder $query) => $this->samePlainItem($query, $item))->lockForUpdate()->first() : null;
            if ($stack === null && $item->itemInfo->is_weight) {
                $this->require($this->backpack->getCountableItemsCount($user) < $user->getBagCount(), 'backpack_full');
            }

            $full = $quantity === $entry->count;
            $full ? $entry->delete() : $entry->decrement('count', $quantity);
            if ($stack !== null) {
                $stack->increment('count', $quantity);
                if ($full) {
                    $item->delete();
                }

                return;
            }
            if (! $full) {
                $item = ItemStackSplitter::copy($item);
            }

            Backpack::createForItem(userId: $user->id, item: $item, count: $quantity);
            if ($item->itemInfo->type === ShareItemType::TREASURE_MAP) {
                // Футляр мог перейти к другому игроку — поиск карты принадлежит тому, кто её достал.
                TreasureHunt::query()->where('map_item_id', $item->id)
                    ->update(['user_id' => $user->id] + ItemStackSplitter::stoppedTreasureSearch());
            }
        }, attempts: 3);
    }

    private function ownedContainer(User $user, int $id, bool $forUpdate = false): Item
    {
        $slot = Backpack::query()->where('user_id', $user->id)->where('item_id', $id)
            ->where('equipped', 0)->where('count', 1)
            ->when($forUpdate, fn (Builder $query) => $query->lockForUpdate())->first();
        abort_if($slot === null, 404);

        $container = $this->unexpired(Item::query())
            ->when($forUpdate, fn (Builder $query) => $query->lockForUpdate())->findOrFail($id);
        abort_unless($container->itemInfo->type === ShareItemType::CONTAINER, 404);

        return $container;
    }

    private function matchingStack(int $containerId, Item $item): ?ItemContainerEntry
    {
        return $this->isPlain($item)
            ? $this->contentsQuery($containerId)->lockForUpdate()
                ->whereHas('item', fn (Builder $query) => $this->samePlainItem($query, $item))->first()
            : null;
    }

    /** Stackable item without per-instance state (gems, runes, upgrades, expiry) — copies are interchangeable. */
    private function isPlain(Item $item): bool
    {
        return $item->itemInfo->is_stackable && $item->expires_at === null
            && (int) $item->socket_count === 0 && (int) $item->rune_slot_count === 0 && (int) $item->upgrade_lvl === 0;
    }

    private function samePlainItem(Builder $query, Item $item): Builder
    {
        return $query->whereKeyNot($item->id)->where('share_item_id', $item->share_item_id)->whereNull('expires_at')
            ->when($item->count_use === null, fn (Builder $q) => $q->whereNull('count_use'), fn (Builder $q) => $q->where('count_use', $item->count_use))
            ->where(fn (Builder $q) => $q->whereNull('upgrade_lvl')->orWhere('upgrade_lvl', 0))
            ->where(fn (Builder $q) => $q->whereNull('socket_count')->orWhere('socket_count', 0))
            ->where(fn (Builder $q) => $q->whereNull('rune_slot_count')->orWhere('rune_slot_count', 0));
    }

    private function contentsQuery(int $containerId): Builder
    {
        return ItemContainerEntry::query()->where('container_item_id', $containerId)
            ->whereHas('item', fn (Builder $query) => $this->unexpired($query));
    }

    private function unexpired(Builder $query): Builder
    {
        return $query->where(fn (Builder $item) => $item->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['container' => __('item-container.'.$message)]);
        }
    }
}
