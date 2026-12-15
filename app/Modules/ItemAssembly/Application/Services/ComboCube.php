<?php

declare(strict_types=1);

namespace App\Modules\ItemAssembly\Application\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\ItemAssembly\Domain\Enums\AssemblyResultMode;
use App\Modules\ItemAssembly\Domain\Enums\AssemblyType;
use App\Modules\ItemAssembly\Domain\Services\WeightedRewardPicker;
use App\Modules\ItemAssembly\Infrastructure\Persistence\Models\ItemAssembly;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ComboCube
{
    public const SLOTS = 9;

    public function __construct(private BackpackService $backpack) {}

    public function inventory(User $user, int $cubeId): Collection
    {
        $this->requireCube($user, $cubeId);

        return $this->ingredients($user)->orderBy('backpacks.sort_order')->orderBy('backpacks.id')->get();
    }

    /** @param list<array{id: int, count: int}> $selection */
    public function transform(User $user, int $cubeId, array $selection): array
    {
        return DB::transaction(function () use ($user, $cubeId, $selection): array {
            $owner = User::query()->without('player')->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->requireCube($owner, $cubeId, lock: true);
            $quantities = array_column($selection, 'count', 'id');
            $slots = $this->ingredients($owner)->whereKey(array_keys($quantities))
                ->orderBy('backpacks.id')->lockForUpdate()->get();

            if ($slots->count() !== count($selection)) {
                $this->reject('combo-cube.unavailable');
            }

            $ingredients = [];
            foreach ($slots as $slot) {
                $quantity = (int) $quantities[$slot->id];
                if ($quantity > $slot->count) {
                    $this->reject('combo-cube.unavailable');
                }
                $id = $slot->item->share_item_id;
                $ingredients[$id] = ($ingredients[$id] ?? 0) + $quantity;
            }
            ksort($ingredients);

            $matches = ItemAssembly::query()
                ->where('type', AssemblyType::COMBO_CUBE->value)
                ->where('is_active', true)
                ->whereHas('components', fn (Builder $query) => $query->whereKey(array_key_first($ingredients)))
                ->with('components')
                ->get()
                ->mapWithKeys(fn (ItemAssembly $candidate): array => [
                    $candidate->id => $this->setCount($candidate->components, $ingredients),
                ])->filter();
            $exact = $matches->filter(fn (int $sets): bool => $sets === 1);
            if ($exact->isNotEmpty()) {
                $matches = $exact;
            }
            if ($matches->count() !== 1) {
                $this->reject($matches->isEmpty() ? 'combo-cube.no_match' : 'combo-cube.ambiguous');
            }

            $assembly = ItemAssembly::query()->whereKey($matches->keys()->first())
                ->where('type', AssemblyType::COMBO_CUBE->value)->where('is_active', true)->sharedLock()->first();
            $sets = $matches->first();
            if ($assembly === null || $this->setCount($assembly->components()->sharedLock()->get(), $ingredients) !== $sets) {
                $this->reject('combo-cube.no_match');
            }
            $rewards = $assembly->rewards()->sharedLock()->get();
            if (! $this->rewardsValid($assembly->result_mode, $rewards)) {
                $this->reject('combo-cube.no_match');
            }
            foreach ($slots as $slot) {
                if (! $this->backpack->removeItem($owner, (int) $slot->item_id, (int) $quantities[$slot->id])) {
                    $this->reject('combo-cube.unavailable');
                }
            }
            $amounts = [];
            if ($rewards->count() === 1) {
                $reward = $rewards->first();
                $amounts[$reward->id] = $sets * (int) $reward->pivot->count;
            } else {
                for ($set = 0; $set < $sets; $set++) {
                    $reward = WeightedRewardPicker::pick($rewards);
                    $amounts[$reward->id] = ($amounts[$reward->id] ?? 0) + (int) $reward->pivot->count;
                }
            }

            $received = [];
            foreach ($amounts as $id => $count) {
                $reward = $rewards->find($id);
                $created = $this->backpack->giveItemsByShareItem($owner, $reward, $count);
                $received[] = ['name' => $reward->name, 'image' => $reward->image, 'count' => $count,
                    'url' => route('items.info', $created[0]->item_id)];
            }

            return $received[0] + ['rewards' => $received];
        }, attempts: 3);
    }

    /**
     * Рецепты куба для списка в окне: ингредиенты с тем, сколько их сейчас есть у героя.
     *
     * @param  Collection<int, Backpack>  $inventory  то, что вернул inventory()
     * @return list<array<string, mixed>>
     */
    public function recipes(Collection $inventory): array
    {
        $owned = [];
        foreach ($inventory as $slot) {
            $id = (int) $slot->item->share_item_id;
            $owned[$id] = ($owned[$id] ?? 0) + (int) $slot->count;
        }

        return ItemAssembly::query()
            ->where('type', AssemblyType::COMBO_CUBE->value)
            ->where('is_active', true)
            ->with(['components', 'rewards'])
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->filter(fn (ItemAssembly $recipe): bool => $recipe->components->isNotEmpty()
                && $this->rewardsValid($recipe->result_mode, $recipe->rewards))
            ->map(static function (ItemAssembly $recipe) use ($owned): array {
                $random = $recipe->result_mode === AssemblyResultMode::RANDOM;
                $rewards = $recipe->rewards->map(static fn (ShareItem $item): array => [
                    'shareItemId' => (int) $item->id, 'name' => $item->name, 'image' => $item->image,
                    'count' => (int) $item->pivot->count,
                ])->values()->all();

                return [
                    'id' => (int) $recipe->id,
                    'name' => (string) ($recipe->name ?: $rewards[0]['name']),
                    'random' => $random,
                    'rewards' => $rewards,
                    'components' => $recipe->components->map(static fn ($item): array => [
                        'shareItemId' => (int) $item->id,
                        'name' => $item->name,
                        'image' => $item->image,
                        'count' => (int) $item->pivot->count,
                        'owned' => $owned[(int) $item->id] ?? 0,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Фиксированный рецепт — ровно одна награда; случайный — одна или несколько с весом >= 1.
     *
     * @param  Collection<int, ShareItem>  $rewards
     */
    private function rewardsValid(AssemblyResultMode $mode, Collection $rewards): bool
    {
        if ($rewards->isEmpty() || ($mode === AssemblyResultMode::FIXED && $rewards->count() !== 1)) {
            return false;
        }

        return ! $rewards->contains(static fn (ShareItem $item): bool => ! $item->is_active
            || $item->type === ShareItemType::RECIPE || $item->pivot->count < 1
            || ($mode === AssemblyResultMode::RANDOM && $item->pivot->weight < 1));
    }

    private function setCount(Collection $components, array $ingredients): int
    {
        if ($components->count() !== count($ingredients)) {
            return 0;
        }
        $sets = null;
        foreach ($components as $component) {
            $required = (int) $component->pivot->count;
            $provided = $ingredients[$component->id] ?? 0;
            if ($required < 1 || $provided < $required || $provided % $required !== 0) {
                return 0;
            }
            $multiple = intdiv($provided, $required);
            if ($sets !== null && $multiple !== $sets) {
                return 0;
            }
            $sets = $multiple;
        }

        return $sets ?? 0;
    }

    private function ingredients(User $user): Builder
    {
        $types = array_filter(ShareItemType::cases(), fn (ShareItemType $type) => $type->canBeCubeIngredient());

        return $this->backpackEntries($user)->whereHas('item.itemInfo', fn (Builder $query) => $query->whereIn('type', ShareItemType::values($types)));
    }

    private function requireCube(User $user, int $id, bool $lock = false): void
    {
        $cube = $this->backpackEntries($user)->where('item_id', $id)
            ->whereHas('item.itemInfo', fn (Builder $query) => $query->where('type', ShareItemType::COMBO_CUBE->value))
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())->first();

        abort_if($cube === null, 404);
    }

    private function backpackEntries(User $user): Builder
    {
        return Backpack::query()->with('item.itemInfo')
            ->where('user_id', $user->id)->where('equipped', 0)->where('count', '>', 0)
            ->whereHas('item', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereNull('expires_at')->orWhere('expires_at', '>', now())));
    }

    private function reject(string $key): never
    {
        throw ValidationException::withMessages(['ingredients' => __($key)]);
    }
}
