<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\GodTreasury\Application\UseCases\Admin\SaveTreasuryMap;
use App\Modules\GodTreasury\Application\UseCases\Admin\SaveTreasurySettings;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryKey;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryMap;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasurySettings;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryTier;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class GodTreasuryAdminController extends Controller
{
    public function index(): View
    {
        $settings = GodTreasurySettings::current();

        return view('god-treasury::admin.index', [
            'settings' => $settings,
            'hall' => $settings?->hall,
            'tiers' => GodTreasuryTier::query()->with('rune')->orderBy('sort_order')->orderBy('id')->get(),
            'maps' => GodTreasuryMap::query()->with(['tier.rune', 'dungeon', 'door'])->withCount('slots')
                ->orderBy('tier_id')->orderBy('id')->get(),
        ]);
    }

    public function saveSettings(Request $request, SaveTreasurySettings $save): RedirectResponse
    {
        $data = $request->validate([
            'hall_location_id' => ['required', 'integer'],
            'spark_share_item_id' => ['required', 'integer'],
            'extension_seconds' => ['required', 'integer', 'min:0', 'max:600'],
            'extension_chance_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'tiers' => ['array'],
            'tiers.*.spark_cost' => ['required', 'integer', 'min:1'],
            'tiers.*.keys_phase_seconds' => ['required', 'integer', 'min:60'],
            'tiers.*.hall_seconds' => ['required', 'integer', 'min:10'],
            'tiers.*.chest_count' => ['required', 'integer', 'min:1', 'max:100'],
            'tiers.*.hall_location_id' => ['nullable', 'integer'],
        ]);
        $tiers = [];
        foreach ($data['tiers'] ?? [] as $tierId => $values) {
            $hall = $values['hall_location_id'] ?? null;
            unset($values['hall_location_id']);
            $tiers[(int) $tierId] = array_map('intval', $values) + ['hall_location_id' => $hall === null ? null : (int) $hall];
        }
        $save->execute([
            'hall_location_id' => (int) $data['hall_location_id'],
            'spark_share_item_id' => (int) $data['spark_share_item_id'],
            'extension_seconds' => (int) $data['extension_seconds'],
            'extension_chance_percent' => (int) $data['extension_chance_percent'],
        ], $tiers);

        return redirect()->route('admin.god_treasury')->with('success', 'Настройки сохранены.');
    }

    public function createMap(Request $request): View
    {
        return $this->form(null, $request->integer('dungeon_id') ?: null);
    }

    public function editMap(Request $request, GodTreasuryMap $map): View
    {
        return $this->form($map, $request->integer('dungeon_id') ?: (int) $map->dungeon_id);
    }

    public function storeMap(Request $request, SaveTreasuryMap $save): RedirectResponse
    {
        $map = $save->execute(null, $this->mapData($request));

        return redirect()->route('admin.god_treasury.map.edit', $map)->with('success', 'Карта добавлена.');
    }

    public function updateMap(Request $request, GodTreasuryMap $map, SaveTreasuryMap $save): RedirectResponse
    {
        $save->execute($map, $this->mapData($request));

        return redirect()->route('admin.god_treasury.map.edit', $map)->with('success', 'Карта сохранена.');
    }

    public function deleteMap(GodTreasuryMap $map): RedirectResponse
    {
        if (SaveTreasuryMap::hasActiveRuns($map)) {
            return back()->withErrors(['map' => 'Карту сейчас проходят игроки. Выключите её и дождитесь, пока походы закончатся.']);
        }
        $map->delete();

        return redirect()->route('admin.god_treasury')->with('success', 'Карта удалена.');
    }

    private function form(?GodTreasuryMap $map, ?int $dungeonId): View
    {
        $map?->load('slots');

        return view('god-treasury::admin.map', [
            'map' => $map,
            'dungeonId' => $dungeonId,
            'tiers' => GodTreasuryTier::query()->with('rune')->orderBy('sort_order')->orderBy('id')->get(),
            'dungeons' => Dungeon::query()->orderBy('id')->get(['id', 'name']),
            'cells' => $dungeonId === null ? collect() : Location::query()->where('dungeon_id', $dungeonId)->orderBy('id')->get(['id', 'name']),
            'sealCount' => count(GodTreasuryKey::shareItemIds()),
        ]);
    }

    /** @return array{tier_id: int, dungeon_id: int, door_location_id: int, start_location_id: ?int, is_active: bool, seals: list<array{location_id: int, name_ru: string, name_uk: string}>} */
    private function mapData(Request $request): array
    {
        $data = $request->validate([
            'tier_id' => ['required', 'integer'],
            'dungeon_id' => ['required', 'integer'],
            'door_location_id' => ['required', 'integer'],
            'start_location_id' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
            'seals' => ['required', 'array'],
            'seals.*.location_id' => ['required', 'integer'],
            'seals.*.name_ru' => ['required', 'string', 'max:100'],
            'seals.*.name_uk' => ['nullable', 'string', 'max:100'],
        ]);

        return [
            'tier_id' => (int) $data['tier_id'],
            'dungeon_id' => (int) $data['dungeon_id'],
            'door_location_id' => (int) $data['door_location_id'],
            'start_location_id' => isset($data['start_location_id']) ? (int) $data['start_location_id'] : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'seals' => array_values(array_map(static fn (array $seal): array => [
                'location_id' => (int) $seal['location_id'],
                'name_ru' => trim((string) $seal['name_ru']),
                'name_uk' => trim((string) ($seal['name_uk'] ?? '')),
            ], $data['seals'])),
        ];
    }
}
