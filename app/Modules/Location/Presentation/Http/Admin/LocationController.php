<?php

declare(strict_types=1);

namespace App\Modules\Location\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Domain\Enums\LocationItemInteractionType;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemOnLocation;
use App\Modules\Location\Domain\Enums\LocationVisualPreset;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Monster\Domain\Services\MapMonstersCache;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Share\Application\Services\ContentTranslationEditor;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Services\Media\AdminImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LocationController extends Controller
{
    private readonly AdminImageStorage $imageStorage;

    public function __construct(?AdminImageStorage $imageStorage = null)
    {
        $this->imageStorage = $imageStorage ?? new AdminImageStorage;
    }

    public function list(): View
    {
        $listLocations = Location::with('map')
            ->orderByDesc('id')
            ->paginate(perPage: 50)
            ->withQueryString();

        return view('admin.location.list', compact('listLocations'));
    }

    public function create(Request $request, ContentTranslationEditor $translationEditor): mixed
    {
        if ($request->isMethod('POST')) {
            $location = new Location;
            $this->fillLocation($location, $request, $translationEditor);
            $location->save();

            return redirect()->route('admin.location.info', $location->id)->with('success', 'Локация создана.');
        }

        return view('admin.location.create');
    }

    public function info(Request $request, Location $location, ContentTranslationEditor $translationEditor): mixed
    {
        if ($request->isMethod('POST')) {
            $this->fillLocation($location, $request, $translationEditor);
            $location->save();

            return redirect()->back()->with('success', 'Сохранено.');
        }

        $location->load(['map', 'northSide', 'southSide', 'eastSide', 'westSide', 'upSide', 'downSide', 'monsters']);
        $locationItems = ItemOnLocation::query()
            ->with('item.itemInfo')
            ->where('location_id', $location->id)
            ->whereNull('dungeon_session_id')
            ->orderByDesc('id')
            ->get();

        $visualEditor = [
            'image' => $location->image,
            'name' => (string) $location->name,
            'effect' => $request->old('visual_effect', $location->visual_effect),
            'presets' => array_column(array_map(fn (LocationVisualPreset $preset) => [
                'id' => $preset->value, 'label' => $preset->label(),
            ], LocationVisualPreset::cases()), 'label', 'id'),
            'structures' => $location->structures()->without(['actions', 'influenceShopSections'])
                ->orderBy('id')->get(['id', 'name'])->map(fn ($structure) => ['id' => $structure->id, 'name' => $structure->name]),
        ];

        return view('admin.location.info', compact('location', 'locationItems', 'visualEditor'));
    }

    public function addMonster(Request $request, Location $location): RedirectResponse
    {
        $aggression = $request->input('aggression');

        $location->monsters()->attach($request->input('monster_id'), [
            'aggression' => $aggression !== '' && $aggression !== null ? (int) $aggression : null,
        ]);

        MapMonstersCache::flush();

        return redirect()->back()->with('success', 'Моб добавлен.');
    }

    public function updateMonsterAggression(Request $request, Location $location, Monster $monster): RedirectResponse
    {
        $aggression = $request->input('aggression');

        $location->monsters()->updateExistingPivot($monster->id, [
            'aggression' => $aggression !== '' && $aggression !== null ? (int) $aggression : null,
        ]);

        return redirect()->back()->with('success', 'Агрессия обновлена.');
    }

    public function deleteMonster(Location $location, Monster $monster): RedirectResponse
    {
        $location->monsters()->detach($monster->id);

        MapMonstersCache::flush();

        return redirect()->back()->with('success', 'Моб удалён.');
    }

    public function addItem(Request $request, Location $location): RedirectResponse
    {
        $data = $request->validate([
            'share_item_id' => ['required', 'integer', 'exists:share_items,id'],
            'count' => ['required', 'integer', 'min:1', 'max:10000'],
            'interaction_type' => ['nullable', 'in:pickup,open_here'],
        ]);

        DB::transaction(function () use ($data, $location): void {
            $shareItem = ShareItem::query()->findOrFail($data['share_item_id']);
            $item = Item::query()->create(['share_item_id' => $shareItem->id]);

            $slot = new ItemOnLocation;
            $slot->item_id = $item->id;
            $slot->location_id = $location->id;
            $slot->dungeon_session_id = null;
            $slot->count = $data['count'];
            $slot->interaction_type = $shareItem->type === ShareItemType::CHEST
                ? LocationItemInteractionType::tryFrom($data['interaction_type'] ?? '')
                    ?? LocationItemInteractionType::OPEN_HERE
                : LocationItemInteractionType::PICKUP;
            $slot->expires_at = null;
            $slot->save();
        });

        return redirect()->back()->with('success', 'Предмет добавлен на локацию.');
    }

    public function deleteItem(Location $location, int $locationItem): RedirectResponse
    {
        $slot = ItemOnLocation::query()
            ->where('id', $locationItem)
            ->where('location_id', $location->id)
            ->firstOrFail();

        $itemId = $slot->item_id;
        $slot->delete();

        $stillUsed = Backpack::query()->where('item_id', $itemId)->exists()
            || ItemOnLocation::query()->where('item_id', $itemId)->exists();
        if (! $stillUsed) {
            Item::query()->whereKey($itemId)->delete();
        }

        return redirect()->back()->with('success', 'Предмет убран с локации.');
    }

    private function fillLocation(Location $location, Request $request, ContentTranslationEditor $translationEditor): void
    {
        if ($request->has('visual_effect')) {
            $location->visual_effect = $this->visualEffect($location, $request);
        }
        $translationEditor->fill($location, $request, ['name', 'description'], ['name']);
        $location->map_id = (int) $request->input('map_id');
        $location->is_locked = (bool) $request->input('is_locked', false);
        $location->north = $request->input('north') ?: null;
        $location->south = $request->input('south') ?: null;
        $location->east = $request->input('east') ?: null;
        $location->west = $request->input('west') ?: null;
        $location->up = $request->input('up') ?: null;
        $location->down = $request->input('down') ?: null;
        $location->count_monster = max(0, (int) $request->input('count_monster', 0));
        $location->min_monster = min(max(1, (int) $request->input('min_monster', 1)), max(1, $location->count_monster));
        $location->percent_respawn_monster = (int) $request->input('percent_respawn_monster', 0);
        $location->time_not_attack = (int) $request->input('time_not_attack', 0);

        if ($request->hasFile('image')) {
            $oldImage = $location->getRawOriginal('image');
            $location->image = $this->storeImage($request->file('image'));
            $this->deleteStorageImage($oldImage);
        } elseif ($request->boolean('delete_image')) {
            $this->deleteStorageImage($location->getRawOriginal('image'));
            $location->image = null;
        }

        MapMonstersCache::flush();
    }

    private function storeImage(UploadedFile $file): string
    {
        return $this->imageStorage->storeOnPublicDisk($file, 'locations');
    }

    private function visualEffect(Location $location, Request $request): ?array
    {
        $data = $request->validate([
            'visual_effect' => ['required', 'array:preset,placement,position,size,structure_id,intensity,speed,density,points'],
            'visual_effect.preset' => ['nullable', Rule::enum(LocationVisualPreset::class)],
            'visual_effect.placement' => ['nullable', Rule::in(['image', 'background'])],
            'visual_effect.position' => ['nullable', Rule::in(['left', 'center', 'right'])],
            'visual_effect.size' => ['nullable', 'integer', 'between:25,140'],
            'visual_effect.intensity' => ['nullable', 'integer', 'between:25,150'],
            'visual_effect.speed' => ['nullable', 'integer', 'between:50,200'],
            'visual_effect.density' => ['nullable', 'integer', 'between:25,100'],
            'visual_effect.structure_id' => ['nullable', 'integer', Rule::exists('structures', 'id')->where(
                fn ($query) => $query->where('location_id', $location->id)->where('is_active', true)
            )],
            'visual_effect.points' => ['sometimes', 'array:runes,embers'],
            'visual_effect.points.*' => ['required', 'array', 'list', 'max:32'],
            'visual_effect.points.*.*' => ['required', 'array', 'list', 'size:2'],
            'visual_effect.points.*.*.*' => ['required', 'numeric', 'between:0,100'],
        ])['visual_effect'];

        $preset = LocationVisualPreset::tryFrom($data['preset'] ?? '');
        if ($preset === null) {
            return null;
        }

        $placement = $data['placement'] ?? ($preset === LocationVisualPreset::HOLIDAY_TREE ? 'background' : 'image');
        if ($preset !== LocationVisualPreset::HOLIDAY_TREE && ! $request->hasFile('image')
            && ($request->boolean('delete_image') || ! $location->image)) {
            throw ValidationException::withMessages(['visual_effect.preset' => 'Для эффекта «'.$preset->label().'» загрузите изображение локации.']);
        }

        return [
            'preset' => $preset->value,
            'placement' => $placement,
            'position' => $data['position'] ?? 'right',
            'size' => (int) ($data['size'] ?? 100),
            'structure_id' => $preset === LocationVisualPreset::HOLIDAY_TREE && isset($data['structure_id']) ? (int) $data['structure_id'] : null,
            'intensity' => (int) ($data['intensity'] ?? 100),
            'speed' => (int) ($data['speed'] ?? 100),
            'density' => (int) ($data['density'] ?? 100),
            'points' => array_map(
                fn (array $points) => array_map(fn (array $point) => array_map(floatval(...), $point), $points),
                $data['points'] ?? [],
            ),
        ];
    }
}
