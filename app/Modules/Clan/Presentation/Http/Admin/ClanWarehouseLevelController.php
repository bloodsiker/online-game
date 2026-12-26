<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Clan\Domain\Models\ClanWarehouseContribution;
use App\Modules\Clan\Domain\Models\ClanWarehouseLevel;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Уровни постройки кланового хранилища: вместимость, монеты и предметы на каждый уровень. */
class ClanWarehouseLevelController extends Controller
{
    public function index(): View
    {
        return view('admin.clan_warehouse_level.index', [
            'levels' => ClanWarehouseLevel::with('items.shareItem')->orderBy('level')->get(),
            'items' => ShareItem::orderBy('name->ru')->get(['id', 'name']),
            'contributions' => ClanWarehouseContribution::query()->selectRaw('level, COUNT(DISTINCT clan_id) as clans')
                ->groupBy('level')->pluck('clans', 'level'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        ClanWarehouseLevel::create($this->validated($request));

        return back()->with('success', 'Уровень хранилища добавлен.');
    }

    public function update(Request $request, ClanWarehouseLevel $level): RedirectResponse
    {
        $level->update($this->validated($request, $level));

        return back()->with('success', 'Уровень хранилища сохранён.');
    }

    public function delete(ClanWarehouseLevel $level): RedirectResponse
    {
        $level->delete();

        return back()->with('success', 'Уровень хранилища удалён.');
    }

    public function addItem(Request $request, ClanWarehouseLevel $level): RedirectResponse
    {
        $data = $request->validate([
            'share_item_id' => ['required', 'integer', 'exists:share_items,id'],
            'count' => ['required', 'integer', 'min:1'],
        ]);
        $level->items()->updateOrCreate(['share_item_id' => $data['share_item_id']], ['count' => $data['count']]);

        return back()->with('success', 'Предмет уровня сохранён.');
    }

    public function deleteItem(ClanWarehouseLevel $level, int $item): RedirectResponse
    {
        $level->items()->whereKey($item)->delete();

        return back()->with('success', 'Предмет уровня удалён.');
    }

    /** @return array{level: int, capacity: int, money: int} */
    private function validated(Request $request, ?ClanWarehouseLevel $level = null): array
    {
        $data = $request->validate([
            'level' => ['required', 'integer', 'min:2', 'max:999', Rule::unique('clan_warehouse_levels', 'level')->ignore($level)],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'money' => ['required', 'integer', 'min:0'],
        ]);

        return ['level' => (int) $data['level'], 'capacity' => (int) $data['capacity'], 'money' => (int) $data['money']];
    }
}
