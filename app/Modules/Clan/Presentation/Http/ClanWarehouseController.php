<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\ItemTooltip\BackpackItemTooltipStrategy;
use App\Modules\Clan\Application\UseCases\GetClanWarehouseContents;
use App\Modules\Clan\Application\UseCases\ResolveClanContext;
use App\Modules\Clan\Domain\Enums\ClanPermission;
use App\Modules\Clan\Domain\Enums\ClanWarehouseAction;
use App\Modules\Clan\Domain\Models\ClanWarehouse;
use App\Modules\Clan\Domain\Models\ClanWarehouseLog;
use App\Modules\Clan\Presentation\ViewData\ClanPage;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ClanWarehouseItemTooltipStrategy;
use App\Modules\Item\Application\ItemTooltip\Strategy\WarehouseLogItemTooltipStrategy;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemContainerEntry;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Presentation\Services\WarehousePagePresenter;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class ClanWarehouseController extends Controller
{
    public function __construct(
        protected readonly ItemTooltipCollector $collector,
        private readonly WarehousePagePresenter $presenter,
    ) {}

    public function contents(Request $request, ResolveClanContext $context, GetClanWarehouseContents $contents, ClanPage $page): View|JsonResponse|RedirectResponse
    {
        try {
            $clan = $context->require($request->user())->clan;
        } catch (RuntimeException $e) {
            return $page->unavailable($e->getMessage());
        }

        return $page->respond('storage', $contents->execute($clan));
    }

    public function put(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $clanWarehouse = Structure::findOrFail($id);

        if (! $clanWarehouse->isClanWarehouse()) {
            abort(404);
        }

        abort_unless((int) $clanWarehouse->location_id === (int) $user->location_id, 403);

        $membership = $user->clanMembership;

        if ($membership === null) {
            session()->flash('message', 'Вы не состоите в клане.');

            if (request()->expectsJson()) {
                return response()->json(['message' => __(session()->pull('message'))], 403);
            }

            return redirect()->route('clan');
        }

        if (! $membership->clan->hasPaidTax()) {
            session()->flash('message', 'Клановое хранилище заблокировано до оплаты ежемесячного налога.');

            if (request()->expectsJson()) {
                return response()->json(['message' => __(session()->pull('message'))], 403);
            }

            return redirect()->route('location');
        }

        if (! $membership->role->hasPermission(ClanPermission::DEPOSIT)) {
            session()->flash('message', 'У вас нет прав класть предметы в хранилище клана.');

            if (request()->expectsJson()) {
                return response()->json(['message' => __(session()->pull('message'))], 403);
            }

            return redirect()->route('location');
        }

        $clan = $membership->clan;
        $countInWarehouse = ClanWarehouse::where('clan_id', $clan->id)
            ->where('structure_id', $clanWarehouse->id)
            ->count();
        $storedItems = [];

        if ($request->isMethod('POST')) {
            $request->validate([
                'item' => ['sometimes', 'array'], 'item.*' => ['array'],
                'item.*.selected' => ['sometimes', 'boolean'],
                'item.*.count' => ['sometimes', 'integer', 'min:1'],
            ]);
            $checkedItems = $request->input('item', []);
            $putItems = array_filter($checkedItems, fn ($p) => isset($p['selected']) && $p['selected'] == 1);

            if (! $putItems) {
                session()->flash('message', 'Не выбраны предметы для хранения.');

                if ($request->expectsJson()) {
                    return response()->json(['message' => __(session()->pull('message'))], 422);
                }

                return redirect()->back();
            }

            $items = Backpack::select('backpacks.*')
                ->with(['item', 'item.itemInfo', 'item.treasureHunt.targetMap'])
                ->join('items', 'backpacks.item_id', '=', 'items.id')
                ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
                ->where('backpacks.user_id', $user->id)
                ->whereIn('backpacks.item_id', array_keys($putItems))
                ->where('equipped', 0)
                ->get();

            $allowedInWarehouse = static fn (Backpack $backpack): bool => $backpack->item->itemInfo->is_clan_warehouse_allowed
                && ($backpack->item->itemInfo->type !== ShareItemType::CONTAINER
                    || ItemContainerEntry::contentsAllow((int) $backpack->item_id, 'is_clan_warehouse_allowed'));
            $blockedItemIds = $items
                ->reject($allowedInWarehouse)
                ->pluck('item_id')
                ->all();
            $items = $items
                ->filter($allowedInWarehouse)
                ->values();

            if ($items->isEmpty()) {
                session()->flash('message', 'Выбранные предметы нельзя положить в хранилище клана.');

                if ($request->expectsJson()) {
                    return response()->json(['message' => __(session()->pull('message'))], 422);
                }

                return redirect()->back();
            }

            $stackableItemIds = $items
                ->filter(static fn (Backpack $backpack): bool => $backpack->item->itemInfo->is_stackable)
                ->pluck('item_id')
                ->map(static fn (mixed $itemId): int => (int) $itemId)
                ->all();
            $existingWarehouseItems = $stackableItemIds === []
                ? collect()
                : ClanWarehouse::query()
                    ->where('clan_id', $clan->id)
                    ->where('structure_id', $clanWarehouse->id)
                    ->whereIn('item_id', $stackableItemIds)
                    ->whereNull('delivery_id')
                    ->get()
                    ->keyBy('item_id');

            $countLeft = $clan->warehouse_capacity - $countInWarehouse;
            $logData = [];

            foreach ($items as $item) {
                if ($countLeft <= 0) {
                    session()->flash('message', 'В хранилище клана нет свободных мест.');
                    break;
                }

                $putCount = $putItems[$item->item_id];
                $wantCount = (int) ($putCount['count'] ?? $item->count);
                $actualCount = min($wantCount, $item->count);
                $storedItems[] = [
                    'name' => $item->item->getNameWithTreasureTerritory(),
                    'count' => $actualCount,
                ];

                $isStackable = $item->item->itemInfo->is_stackable;
                $existing = $isStackable
                    ? $existingWarehouseItems->get((int) $item->item_id)
                    : null;

                if ($existing) {
                    $existing->count += $actualCount;
                    $existing->save();
                } else {
                    $createdWarehouseItem = ClanWarehouse::create([
                        'clan_id' => $clan->id,
                        'structure_id' => $clanWarehouse->id,
                        'depositor_user_id' => $user->id,
                        // Часть стака остаётся в рюкзаке — на склад кладём копию предмета, а не тот же items.id.
                        'item_id' => $item->count > $actualCount ? $this->duplicateItem((int) $item->item_id) : $item->item_id,
                        'count' => $actualCount,
                    ]);
                    if ($isStackable) {
                        $existingWarehouseItems->put((int) $item->item_id, $createdWarehouseItem);
                    }
                    $countLeft--;
                    $countInWarehouse++;
                }

                if ($item->count <= $actualCount) {
                    $item->delete();
                } else {
                    $item->count -= $actualCount;
                    $item->save();
                }

                $logData[] = [
                    'clan_id' => $clan->id,
                    'user_id' => $user->id,
                    'structure_id' => $clanWarehouse->id,
                    'item_id' => $item->item_id,
                    'action' => ClanWarehouseAction::PUT,
                    'count' => $actualCount,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if ($logData) {
                ClanWarehouseLog::insert($logData);
            }

            if ($blockedItemIds !== []) {
                session()->flash('message', 'Часть выбранных предметов нельзя положить в хранилище клана.');
            }
        }

        $backpackItems = Backpack::select('backpacks.*')
            ->with(['item', 'item.itemInfo', 'item.treasureHunt.targetMap'])
            ->join('items', 'backpacks.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('backpacks.user_id', $user->id)
            ->where('equipped', 0)
            ->where('share_items.is_clan_warehouse_allowed', true)
            ->orderBy('share_items.type', 'desc')
            ->get();

        $this->collector->collectFrom(new BackpackItemTooltipStrategy($backpackItems));

        $countInWarehouse = ClanWarehouse::where('clan_id', $clan->id)->where('structure_id', $id)->count();
        if ($request->boolean('plain') && ! $request->expectsJson()) {
            $itemTooltipScript = $this->collector->renderScript();
            $tooltips = $this->collector->all();

            return view('clan::warehouse.put', compact('clanWarehouse', 'clan', 'membership', 'backpackItems', 'countInWarehouse', 'itemTooltipScript', 'tooltips'));
        }

        $page = $this->presenter->clan($clanWarehouse, $clan, 'put', $backpackItems, $countInWarehouse, $this->collector->all());

        return $this->respond($request, $page, $storedItems);
    }

    public function take(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $clanWarehouse = Structure::findOrFail($id);

        if (! $clanWarehouse->isClanWarehouse()) {
            abort(404);
        }

        abort_unless((int) $clanWarehouse->location_id === (int) $user->location_id, 403);

        $membership = $user->clanMembership;

        if ($membership === null) {
            session()->flash('message', 'Вы не состоите в клане.');

            if (request()->expectsJson()) {
                return response()->json(['message' => __(session()->pull('message'))], 403);
            }

            return redirect()->route('clan');
        }

        if (! $membership->clan->hasPaidTax()) {
            session()->flash('message', 'Клановое хранилище заблокировано до оплаты ежемесячного налога.');

            if (request()->expectsJson()) {
                return response()->json(['message' => __(session()->pull('message'))], 403);
            }

            return redirect()->route('location');
        }

        if (! $membership->role->hasPermission(ClanPermission::WITHDRAW_ITEMS)) {
            session()->flash('message', 'У вас нет прав забирать предметы из хранилища клана.');

            if (request()->expectsJson()) {
                return response()->json(['message' => __(session()->pull('message'))], 403);
            }

            return redirect()->route('location');
        }

        $clan = $membership->clan;
        $countInWarehouse = ClanWarehouse::where('clan_id', $clan->id)
            ->where('structure_id', $clanWarehouse->id)
            ->count();

        if ($request->isMethod('POST')) {
            $request->validate([
                'item' => ['sometimes', 'array'], 'item.*' => ['array'],
                'item.*.selected' => ['sometimes', 'boolean'],
                'item.*.count' => ['sometimes', 'integer', 'min:1'],
            ]);
            $checkedItems = $request->input('item', []);
            $takeItems = array_filter($checkedItems, fn ($p) => isset($p['selected']) && $p['selected'] == 1);

            if (! $takeItems) {
                session()->flash('message', 'Не выбраны предметы для получения.');

                if ($request->expectsJson()) {
                    return response()->json(['message' => __(session()->pull('message'))], 422);
                }

                return redirect()->back();
            }

            $items = ClanWarehouse::with(['item', 'item.itemInfo', 'item.treasureHunt.targetMap'])
                ->where('clan_id', $clan->id)
                ->where('structure_id', $clanWarehouse->id)
                ->whereIn('id', array_keys($takeItems))
                ->whereNull('delivery_id')
                ->get();

            $stackableShareItemIds = $items
                ->filter(static fn (ClanWarehouse $warehouseItem): bool => $warehouseItem->item->itemInfo->is_stackable)
                ->pluck('item.share_item_id')
                ->map(static fn (mixed $shareItemId): int => (int) $shareItemId)
                ->unique()
                ->values()
                ->all();
            $existingBackpackItems = $stackableShareItemIds === []
                ? collect()
                : Backpack::query()
                    ->select('backpacks.*')
                    ->addSelect('items.share_item_id as stack_share_item_id')
                    ->join('items', 'backpacks.item_id', '=', 'items.id')
                    ->where('backpacks.user_id', $user->id)
                    ->whereIn('items.share_item_id', $stackableShareItemIds)
                    ->get()
                    ->keyBy('stack_share_item_id');

            $logData = [];

            foreach ($items as $wItem) {
                $wantCount = (int) ($takeItems[$wItem->id]['count'] ?? $wItem->count);
                $actualCount = min($wantCount, $wItem->count);

                $isStackable = $wItem->item->itemInfo->is_stackable;
                $shareItemId = (int) $wItem->item->share_item_id;
                $existing = $isStackable
                    ? $existingBackpackItems->get($shareItemId)
                    : null;

                if ($existing) {
                    $existing->count += $actualCount;
                    $existing->save();
                } else {
                    $createdBackpackItem = Backpack::create([
                        'user_id' => $user->id,
                        // Часть стака остаётся на складе — в рюкзак кладём копию предмета, а не тот же items.id.
                        'item_id' => $wItem->count > $actualCount ? $this->duplicateItem((int) $wItem->item_id) : $wItem->item_id,
                        'count' => $actualCount,
                    ]);
                    if ($isStackable) {
                        $existingBackpackItems->put($shareItemId, $createdBackpackItem);
                    }
                }

                if ($wItem->count <= $actualCount) {
                    $wItem->delete();
                } else {
                    $wItem->count -= $actualCount;
                    $wItem->save();
                }

                $logData[] = [
                    'clan_id' => $clan->id,
                    'user_id' => $user->id,
                    'structure_id' => $clanWarehouse->id,
                    'item_id' => $wItem->item_id,
                    'action' => ClanWarehouseAction::TAKE,
                    'count' => $actualCount,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if ($logData) {
                ClanWarehouseLog::insert($logData);
            }
        }

        $warehouseItems = ClanWarehouse::with(['item', 'item.itemInfo', 'item.treasureHunt.targetMap', 'depositor'])
            ->join('items', 'clan_warehouses.item_id', '=', 'items.id')
            ->join('share_items', 'items.share_item_id', '=', 'share_items.id')
            ->where('clan_id', $clan->id)
            ->where('structure_id', $clanWarehouse->id)
            ->whereNull('clan_warehouses.delivery_id')
            ->orderBy('share_items.type', 'desc')
            ->select('clan_warehouses.*')
            ->get();

        $this->collector->collectFrom(new ClanWarehouseItemTooltipStrategy($warehouseItems));

        $countInWarehouse = ClanWarehouse::where('clan_id', $clan->id)->where('structure_id', $id)->count();
        if ($request->boolean('plain') && ! $request->expectsJson()) {
            $itemTooltipScript = $this->collector->renderScript();
            $tooltips = $this->collector->all();

            return view('clan::warehouse.take', compact('clanWarehouse', 'clan', 'membership', 'warehouseItems', 'countInWarehouse', 'itemTooltipScript', 'tooltips'));
        }

        $page = $this->presenter->clan($clanWarehouse, $clan, 'take', $warehouseItems, $countInWarehouse, $this->collector->all());

        return $this->respond($request, $page);
    }

    public function logs(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $clanWarehouse = Structure::findOrFail($id);

        if (! $clanWarehouse->isClanWarehouse()) {
            abort(404);
        }

        abort_unless((int) $clanWarehouse->location_id === (int) $user->location_id, 403);

        $membership = $user->clanMembership;

        if ($membership === null) {
            session()->flash('message', 'Вы не состоите в клане.');

            if (request()->expectsJson()) {
                return response()->json(['message' => __(session()->pull('message'))], 403);
            }

            return redirect()->route('clan');
        }

        if (! $membership->clan->hasPaidTax()) {
            session()->flash('message', 'Клановое хранилище заблокировано до оплаты ежемесячного налога.');

            if (request()->expectsJson()) {
                return response()->json(['message' => __(session()->pull('message'))], 403);
            }

            return redirect()->route('location');
        }

        $clan = $membership->clan;

        $logs = ClanWarehouseLog::with(['user', 'item.itemInfo'])
            ->where('clan_id', $clan->id)
            ->where('structure_id', $clanWarehouse->id)
            ->orderByDesc('created_at')
            ->paginate(50);

        $this->collector->collectFrom(new WarehouseLogItemTooltipStrategy($logs->getCollection()->filter(fn ($log) => $log->item?->itemInfo !== null)));

        if ($request->boolean('plain') && ! $request->expectsJson()) {
            $itemTooltipScript = $this->collector->renderScript();

            return view('clan::warehouse.logs', compact('clanWarehouse', 'clan', 'membership', 'logs', 'itemTooltipScript'));
        }

        $page = $this->presenter->clan($clanWarehouse, $clan, 'logs', $logs, 0, $this->collector->all(), $logs);

        return $this->respond($request, $page);
    }

    private function duplicateItem(int $itemId): int
    {
        $copy = Item::query()->findOrFail($itemId)->replicate();
        $copy->save();

        return (int) $copy->id;
    }

    private function respond(Request $request, array $page, array $storedItems = []): mixed
    {
        if ($request->expectsJson()) {
            if ($request->isMethod('POST')) {
                return response()->json([
                    'page' => $page,
                    'message' => __(session()->pull('message', '')),
                    'success' => true,
                    'storedItems' => $storedItems,
                ]);
            }

            return response()->json($page);
        }

        return view('warehouse::vue-page', compact('page'));
    }
}
