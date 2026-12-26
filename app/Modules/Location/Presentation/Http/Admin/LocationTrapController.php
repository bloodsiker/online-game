<?php

declare(strict_types=1);

namespace App\Modules\Location\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\Location\Application\Services\TrapHotspotRotator;
use App\Modules\Location\Application\Services\TrapService;
use App\Modules\Location\Domain\Enums\TrapPlacementMode;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Share\Application\Services\ContentTranslationEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LocationTrapController extends Controller
{
    private const DIRECTIONS = ['north', 'south', 'east', 'west'];

    public function __construct(
        private readonly TrapService $traps,
        private readonly TrapHotspotRotator $rotator,
    ) {}

    public function list(): View
    {
        $traps = LocationTrap::with(['points.location', 'points.toLocation', 'map'])->withCount('hotspots')->orderByDesc('id')->get();

        return view('admin.location_trap.list', ['traps' => $traps, 'types' => $this->traps->types()]);
    }

    public function create(Request $request, ContentTranslationEditor $translationEditor): mixed
    {
        if ($request->isMethod('POST')) {
            $trap = new LocationTrap;
            $this->save($trap, $request, $translationEditor);

            return redirect()->route('admin.location-trap.info', $trap->id)->with('success', 'Ловушка создана.');
        }

        return view('admin.location_trap.create', $this->formData(null));
    }

    public function info(Request $request, LocationTrap $locationTrap, ContentTranslationEditor $translationEditor): mixed
    {
        if ($request->isMethod('POST')) {
            $this->save($locationTrap, $request, $translationEditor);

            return redirect()->back()->with('success', 'Сохранено.');
        }

        return view('admin.location_trap.info', $this->formData($locationTrap));
    }

    public function rotate(LocationTrap $locationTrap): RedirectResponse
    {
        if ($locationTrap->mode !== TrapPlacementMode::ROTATING) {
            return redirect()->back()->with('error', 'Очаги есть только у ловушек в режиме «блуждающие очаги».');
        }

        $picked = $this->rotator->rotate($locationTrap);

        return redirect()->back()->with('success', 'Очаги сменены: '.count($picked).'.');
    }

    public function delete(LocationTrap $locationTrap): RedirectResponse
    {
        $locationTrap->delete();

        return redirect()->route('admin.location-traps')->with('success', 'Ловушка удалена.');
    }

    /** @return array<string, mixed> */
    private function formData(?LocationTrap $trap): array
    {
        $trap?->load(['points.location', 'points.toLocation', 'hotspots.location']);
        $zoneIds = $trap !== null && $trap->mode->isZone() ? $trap->points->pluck('location_id')->all() : [];
        $excludedIds = $trap?->excludedLocationIds() ?? [];

        return [
            'trap' => $trap,
            'types' => $this->traps->types(),
            'modes' => TrapPlacementMode::cases(),
            'directions' => self::DIRECTIONS,
            'effects' => Effect::query()->where('type', 'debuff')->orderBy('slug')->get(),
            'maps' => Map::query()->orderBy('id')->get(),
            'zoneLocations' => Location::query()->whereKey($zoneIds)->get(),
            'excludedLocations' => Location::query()->whereKey($excludedIds)->get(),
        ];
    }

    private function save(LocationTrap $trap, Request $request, ContentTranslationEditor $translationEditor): void
    {
        $types = $this->traps->types();
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys($types))],
            'mode' => ['required', Rule::enum(TrapPlacementMode::class)],
            'config' => ['nullable', 'array'],
            'points' => ['nullable', 'array'],
            'points.*.location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'points.*.direction' => ['nullable', Rule::in(self::DIRECTIONS)],
            'points.*.to_location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'map_id' => ['nullable', 'integer', 'exists:maps,id'],
            'zone_location_ids' => ['nullable', 'array'],
            'zone_location_ids.*' => ['integer', 'exists:locations,id'],
            'excluded_location_ids' => ['nullable', 'array'],
            'excluded_location_ids.*' => ['integer', 'exists:locations,id'],
            'trigger_chance' => ['nullable', 'integer', 'min:1', 'max:100'],
            'active_count' => ['nullable', 'integer', 'min:0', 'max:500'],
            'rotate_minutes' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $mode = TrapPlacementMode::from($data['mode']);
        $points = collect($data['points'] ?? [])->filter(static fn (array $point): bool => ! empty($point['location_id']))->values();
        $zoneIds = array_values(array_unique(array_map('intval', $data['zone_location_ids'] ?? [])));
        $this->validatePlacement($mode, $types[$data['type']]->supportsZones(), $points->count(), $data['map_id'] ?? null, $zoneIds, $data);

        $config = [];
        foreach ($types[$data['type']]->configFields() as $field) {
            $value = $request->input('config.'.$field['key']);
            if ($value === null || $value === '') {
                continue;
            }
            $config[$field['key']] = match ($field['kind']) {
                'number' => is_numeric($value) ? $value + 0 : $field['default'],
                default => trim((string) $value),
            };
        }

        $translationEditor->fill($trap, $request, ['name']);
        $trap->fill([
            'type' => $data['type'],
            'mode' => $mode,
            'map_id' => $mode->isZone() ? ($data['map_id'] ?? null) : null,
            'trigger_chance' => $mode->isZone() ? (int) ($data['trigger_chance'] ?? 100) : 100,
            'active_count' => $mode === TrapPlacementMode::ROTATING ? (int) $data['active_count'] : 0,
            'rotate_minutes' => $mode === TrapPlacementMode::ROTATING ? (int) $data['rotate_minutes'] : 0,
            'excluded_location_ids' => $mode->isZone() ? array_values(array_unique(array_map('intval', $data['excluded_location_ids'] ?? []))) : null,
            'config' => $config,
            'is_active' => $request->boolean('is_active'),
        ]);

        DB::transaction(function () use ($trap, $mode, $points, $zoneIds): void {
            $trap->save();
            $trap->points()->delete();
            $rows = $mode === TrapPlacementMode::POINTS
                ? $points->map(static fn (array $point): array => [
                    'location_id' => (int) $point['location_id'],
                    'direction' => ($point['direction'] ?? '') ?: null,
                    'to_location_id' => ! empty($point['to_location_id']) ? (int) $point['to_location_id'] : null,
                ])->all()
                : array_map(static fn (int $id): array => ['location_id' => $id, 'direction' => null, 'to_location_id' => null], $zoneIds);
            $trap->points()->createMany($rows);
        });

        // Очаги пересчитываем сразу, чтобы изменения зоны действовали без ожидания планировщика.
        if ($mode === TrapPlacementMode::ROTATING && $trap->is_active) {
            $this->rotator->rotate($trap->fresh());
        } else {
            $trap->hotspots()->delete();
        }
    }

    /**
     * @param  list<int>  $zoneIds
     * @param  array<string, mixed>  $data
     */
    private function validatePlacement(TrapPlacementMode $mode, bool $supportsZones, int $pointCount, mixed $mapId, array $zoneIds, array $data): void
    {
        $errors = match (true) {
            $mode === TrapPlacementMode::POINTS && $pointCount === 0 => ['points' => 'Добавьте хотя бы одну точку (локация + направление).'],
            $mode->isZone() && ! $supportsZones => ['mode' => 'Этот тип ловушки ставится только на переходы.'],
            $mode->isZone() && $mapId === null && $zoneIds === [] => ['map_id' => 'Выберите карту целиком или хотя бы одну локацию зоны.'],
            $mode === TrapPlacementMode::ROTATING && (int) ($data['active_count'] ?? 0) < 1 => ['active_count' => 'Сколько очагов держать одновременно — минимум 1.'],
            $mode === TrapPlacementMode::ROTATING && (int) ($data['rotate_minutes'] ?? 0) < 1 => ['rotate_minutes' => 'Как часто менять очаги — минимум 1 минута.'],
            default => [],
        };

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
