<?php

declare(strict_types=1);

namespace App\Modules\Monster\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Battle\Domain\Enums\BossMechanicType;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Monster\Application\Services\MonsterMovementService;
use App\Modules\Monster\Domain\Enums\MonsterAttackStyle;
use App\Modules\Monster\Domain\Enums\MonsterAttackType;
use App\Modules\Monster\Domain\Enums\MonsterType;
use App\Modules\Monster\Domain\Services\MapMonstersCache;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossAbility;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossMechanic;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossPhase;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterEffect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterSummonPool;
use App\Modules\Share\Application\Services\ContentTranslationEditor;
use App\Modules\Share\Domain\Enums\CombatPassiveType;
use App\Modules\Share\Domain\Enums\Element;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Services\Media\AdminImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MonsterController extends Controller
{
    private readonly AdminImageStorage $imageStorage;

    public function __construct(?AdminImageStorage $imageStorage = null)
    {
        $this->imageStorage = $imageStorage ?? new AdminImageStorage;
    }

    public function list(Request $request): View
    {
        $filters = [
            'monster_name' => trim((string) $request->query('monster_name', '')),
            'q' => trim((string) $request->query('q', '')),
            'level_from' => $request->query('level_from'),
            'level_to' => $request->query('level_to'),
            'is_boss' => (string) $request->query('is_boss', ''),
        ];

        $monsterNames = Monster::query()
            ->select('name->ru as canonical_name')
            ->distinct()
            ->orderBy('name->ru')
            ->pluck('canonical_name');

        $listMonsters = Monster::query()
            ->when($filters['monster_name'] !== '', fn ($query) => $query->where('name->ru', $filters['monster_name']))
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $search = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['q']).'%';
                $query->where(function ($query) use ($search): void {
                    $query->searchTranslations($search, ['name', 'description']);
                });
            })
            ->when(is_numeric($filters['level_from']), fn ($query) => $query->where('lvl', '>=', (int) $filters['level_from']))
            ->when(is_numeric($filters['level_to']), fn ($query) => $query->where('lvl', '<=', (int) $filters['level_to']))
            ->when(in_array($filters['is_boss'], ['0', '1'], true), fn ($query) => $query->where('is_boss', (int) $filters['is_boss']))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.monster.list', compact('listMonsters', 'monsterNames', 'filters'));
    }

    public function create(Request $request): mixed
    {
        if ($request->isMethod('POST')) {
            $monster = new Monster;
            $this->fillMonster($monster, $request);
            $monster->save();

            return redirect()->route('admin.monster.info', $monster->id)
                ->with('success', 'Монстр создан.');
        }

        return view('admin.monster.create');
    }

    public function info(Request $request, Monster $monster): mixed
    {
        if ($request->isMethod('POST')) {
            $this->fillMonster($monster, $request);
            $monster->save();
            MapMonstersCache::flush();

            return redirect()->back()->with('success', 'Сохранено.');
        }

        $monster->load(['items', 'locations.map', 'effects', 'movement.map']);
        $movementLocationIds = old('location_ids', $monster->movement?->location_ids ?? []);
        $movementLocationIds = is_array($movementLocationIds) ? $movementLocationIds : [];
        $movementLocations = Location::query()->whereIn('id', $movementLocationIds)->get();
        $movementMap = Map::query()->find((int) old('map_id', $monster->movement?->map_id));
        if ($monster->is_boss) {
            $monster->load(['phases', 'mechanics.ability', 'summonPool']);
        }

        $mechanicTypes = BossMechanicType::cases();
        $bossAbilities = BossAbility::query()->orderBy('mechanic_type')->orderBy('id')->get();
        $allMonsters = Monster::orderBy('name->ru')->get();
        $availableEffects = Effect::query()
            ->where('type', 'debuff')
            ->where(fn ($query) => $query
                ->whereIn('active_type', $this->assignableEffectTypes())
                ->orWhereNotNull('stat_modifiers'))
            ->whereNotIn('id', $monster->effects->modelKeys())
            ->orderBy('name->ru')
            ->get();

        return view('admin.monster.info', compact('monster', 'mechanicTypes', 'bossAbilities', 'allMonsters', 'availableEffects', 'movementLocations', 'movementMap'));
    }

    public function saveMovement(Request $request, Monster $monster, MonsterMovementService $movement): RedirectResponse
    {
        $movement->configure($monster, $request->only(['enabled', 'mode', 'map_id', 'location_ids', 'interval_minutes']));

        return redirect()->route('admin.monster.info', $monster->id)->with('success', 'Настройки перемещения босса сохранены.');
    }

    public function infoDrop(Request $request, Monster $monster): RedirectResponse
    {
        $dropChance = $this->validatedDropChance($request);

        $monster->items()->attach($request->input('share_item_id'), [
            'drop_chance' => $dropChance,
            'min_count' => (int) $request->input('min_count', 1),
            'max_count' => (int) $request->input('max_count', 1),
        ]);

        return redirect()->back()->with('success', 'Предмет добавлен.');
    }

    public function infoDropUpdate(Request $request, Monster $monster, ShareItem $item): RedirectResponse
    {
        $dropChance = $this->validatedDropChance($request);

        $monster->items()->updateExistingPivot($item->id, [
            'drop_chance' => $dropChance,
            'min_count' => (int) $request->input('min_count', 1),
            'max_count' => (int) $request->input('max_count', 1),
        ]);

        return redirect()->back()->with('success', 'Дроп обновлён.');
    }

    private function validatedDropChance(Request $request): float
    {
        return (float) $request->validate([
            'drop_chance' => ['required', 'numeric', 'decimal:0,3', 'between:0,100'],
        ])['drop_chance'];
    }

    public function infoDropDeleteItem(Monster $monster, ShareItem $item): RedirectResponse
    {
        $monster->items()->detach($item->id);

        return redirect()->back()->with('success', 'Предмет удалён.');
    }

    public function addEffect(Request $request, Monster $monster): RedirectResponse
    {
        $data = $this->validateEffectAssignment($request);
        $effect = Effect::query()
            ->whereKey($data['effect_id'])
            ->where('type', 'debuff')
            ->where(fn ($query) => $query
                ->whereIn('active_type', $this->assignableEffectTypes())
                ->orWhereNotNull('stat_modifiers'))
            ->firstOrFail();

        MonsterEffect::query()->updateOrCreate(
            ['monster_id' => $monster->id, 'effect_id' => $effect->id],
            [
                'chance' => $data['chance'],
                'duration_seconds' => $data['duration_seconds'],
                'power_percent' => $data['power_percent'] ?? null,
                'trigger_on_hit' => true,
            ],
        );

        return redirect()->back()->with('success', 'Эффект после удара добавлен.');
    }

    public function updateEffect(Request $request, Monster $monster, Effect $effect): RedirectResponse
    {
        $data = $this->validateEffectAssignment($request, includeEffect: false);

        MonsterEffect::query()
            ->where('monster_id', $monster->id)
            ->where('effect_id', $effect->id)
            ->firstOrFail()
            ->update([
                'chance' => $data['chance'],
                'duration_seconds' => $data['duration_seconds'],
                'power_percent' => $data['power_percent'] ?? null,
                'trigger_on_hit' => true,
            ]);

        return redirect()->back()->with('success', 'Параметры эффекта обновлены.');
    }

    public function deleteEffect(Monster $monster, Effect $effect): RedirectResponse
    {
        $monster->effects()->detach($effect->id);

        return redirect()->back()->with('success', 'Эффект после удара удалён.');
    }

    public function infoLocation(Monster $monster): View
    {
        $monster->load(['locations.map']);
        $locations = Location::orderBy('name->ru')->get();

        return view('admin.monster.info_location', compact('monster', 'locations'));
    }

    public function location(Request $request, Monster $monster): RedirectResponse
    {
        $aggression = $request->input('aggression');

        $monster->locations()->attach($request->input('location_id'), [
            'aggression' => $aggression !== '' && $aggression !== null ? (int) $aggression : null,
        ]);

        MapMonstersCache::flush();

        return redirect()->back()->with('success', 'Локация добавлена.');
    }

    public function updateLocation(Request $request, Monster $monster, Location $location): JsonResponse
    {
        $aggression = $request->input('aggression');

        $monster->locations()->updateExistingPivot($location->id, [
            'aggression' => $aggression !== '' && $aggression !== null ? (int) $aggression : null,
        ]);

        MapMonstersCache::flush();

        return response()->json(['status' => 'ok']);
    }

    public function deleteLocation(Monster $monster, Location $location): RedirectResponse
    {
        $monster->locations()->detach($location->id);

        MapMonstersCache::flush();

        return redirect()->back()->with('success', 'Локация удалена.');
    }

    /** @return array{effect_id?: int, chance: float, duration_seconds: int, power_percent?: float|null} */
    private function validateEffectAssignment(Request $request, bool $includeEffect = true): array
    {
        $rules = [
            'chance' => ['required', 'numeric', 'min:0', 'max:100'],
            'duration_seconds' => ['required', 'integer', 'min:1'],
            'power_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];

        if ($includeEffect) {
            $rules['effect_id'] = ['required', 'integer', 'exists:effects,id'];
        }

        return $request->validate($rules);
    }

    /** @return list<string> */
    private function assignableEffectTypes(): array
    {
        return array_values(array_map(
            static fn (ActiveEffectType $type): string => $type->value,
            array_filter(
                ActiveEffectType::cases(),
                static fn (ActiveEffectType $type): bool => $type->isDoT() || $type->isControl(),
            ),
        ));
    }

    // ── Boss Phases ───────────────────────────────────────────────────────────

    public function addPhase(Request $request, Monster $monster, ContentTranslationEditor $translationEditor): RedirectResponse
    {
        $phase = new BossPhase;
        $translationEditor->fill($phase, $request, ['description'], []);
        $phase->fill([
            'monster_id' => $monster->id,
            'phase_number' => (int) $request->input('phase_number', 1),
            'hp_threshold' => (int) $request->input('hp_threshold', 50),
            'stats_modifiers' => $request->filled('stats_modifiers') ? json_decode($request->input('stats_modifiers'), true) : null,
            'new_skills' => $request->filled('new_skills') ? json_decode($request->input('new_skills'), true) : null,
            'removed_skills' => $request->filled('removed_skills') ? json_decode($request->input('removed_skills'), true) : null,
        ]);
        $phase->save();

        return redirect()->back()->with('success', 'Фаза добавлена.');
    }

    public function updatePhase(Request $request, Monster $monster, BossPhase $phase, ContentTranslationEditor $translationEditor): RedirectResponse
    {
        abort_unless((int) $phase->monster_id === (int) $monster->id, 404);
        $translationEditor->fill($phase, $request, ['description'], []);
        $phase->phase_number = (int) $request->input('phase_number', 1);
        $phase->hp_threshold = (int) $request->input('hp_threshold', 50);
        $phase->stats_modifiers = $request->filled('stats_modifiers') ? json_decode($request->input('stats_modifiers'), true) : null;
        $phase->new_skills = $request->filled('new_skills') ? json_decode($request->input('new_skills'), true) : null;
        $phase->removed_skills = $request->filled('removed_skills') ? json_decode($request->input('removed_skills'), true) : null;
        $phase->save();

        return redirect()->back()->with('success', 'Фаза обновлена.');
    }

    public function deletePhase(Monster $monster, BossPhase $phase): RedirectResponse
    {
        $phase->delete();

        return redirect()->back()->with('success', 'Фаза удалена.');
    }

    // ── Boss Mechanics ────────────────────────────────────────────────────────

    public function addMechanic(Request $request, Monster $monster): RedirectResponse
    {
        $mechanic = new BossMechanic([
            'monster_id' => $monster->id,
            'trigger_hp_percent' => $request->filled('trigger_hp_percent') ? (int) $request->input('trigger_hp_percent') : null,
            'trigger_turn' => $request->filled('trigger_turn') ? (int) $request->input('trigger_turn') : null,
            'priority' => (int) $request->input('priority', 0),
            'is_active' => (bool) $request->input('is_active', true),
            'config' => $request->filled('config') ? json_decode($request->input('config'), true) : null,
        ]);
        $this->syncMechanicAbility($mechanic, $request);
        $this->syncMechanicImage($mechanic, $request);
        $mechanic->save();

        return redirect()->back()->with('success', 'Механика добавлена.');
    }

    public function updateMechanic(Request $request, Monster $monster, BossMechanic $mechanic): RedirectResponse
    {
        $this->syncMechanicAbility($mechanic, $request);
        $mechanic->trigger_hp_percent = $request->filled('trigger_hp_percent') ? (int) $request->input('trigger_hp_percent') : null;
        $mechanic->trigger_turn = $request->filled('trigger_turn') ? (int) $request->input('trigger_turn') : null;
        $mechanic->priority = (int) $request->input('priority', 0);
        $mechanic->is_active = (bool) $request->input('is_active', true);
        $mechanic->config = $request->filled('config') ? json_decode($request->input('config'), true) : null;
        $this->syncMechanicImage($mechanic, $request);
        $mechanic->save();

        return redirect()->back()->with('success', 'Механика обновлена.');
    }

    public function deleteMechanic(Monster $monster, BossMechanic $mechanic): RedirectResponse
    {
        $mechanic->delete();

        return redirect()->back()->with('success', 'Механика удалена.');
    }

    public function toggleMechanic(Monster $monster, BossMechanic $mechanic): RedirectResponse
    {
        $mechanic->is_active = ! $mechanic->is_active;
        $mechanic->save();

        return redirect()->back()->with('success', $mechanic->is_active ? 'Механика включена.' : 'Механика отключена.');
    }

    // ── Пул призыва (кого может призвать этот босс) ─────────────────────────────

    public function addSummonPool(Request $request, Monster $monster): RedirectResponse
    {
        MonsterSummonPool::create([
            'monster_id' => $monster->id,
            'minion_monster_id' => (int) $request->input('minion_monster_id'),
            'weight' => max(1, (int) $request->input('weight', 1)),
        ]);

        return redirect()->back()->with('success', 'Моб добавлен в пул призыва.');
    }

    public function deleteSummonPool(Monster $monster, MonsterSummonPool $summonPool): RedirectResponse
    {
        $summonPool->delete();

        return redirect()->back()->with('success', 'Моб удалён из пула призыва.');
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function fillMonster(Monster $monster, Request $request): void
    {
        app(ContentTranslationEditor::class)->fill($monster, $request);
        $monster->lvl = (int) $request->input('lvl', 1);
        $monster->hp = (int) $request->input('hp', 1);
        $monster->armor = (int) $request->input('armor', 0);
        $monster->dodge = (int) $request->input('dodge', 0);
        $monster->critical = (int) $request->input('critical', 0);
        $monster->min_dmg = (float) $request->input('min_dmg', 0);
        $monster->max_dmg = (float) $request->input('max_dmg', 0);
        $monster->attack_type = MonsterAttackType::tryFrom((string) $request->input('attack_type'))
            ?? MonsterAttackType::PHYSICAL;
        $monster->attack_style = MonsterAttackStyle::tryFrom((string) $request->input('attack_style'))
            ?? MonsterAttackStyle::STRIKE;
        $monster->monster_type = MonsterType::tryFrom((string) $request->input('monster_type'));
        $monster->magic_attack = max(0, (int) $request->input('magic_attack', 0));
        $monster->magic_power_coefficient = max(0, (float) $request->input('magic_power_coefficient', 0));
        $monster->magic_resistance = max(0, (int) $request->input('magic_resistance', $monster->lvl));
        $monster->aggression = (int) $request->input('aggression', 0);
        // Стихии есть только в форме редактирования: при создании поля не приходят и значения не трогаем.
        if ($request->has('element_power')) {
            $monster->element = Element::tryFrom((string) $request->input('element'));
            $monster->element_power = $monster->element === null ? 0 : max(0, min(300, (int) $request->input('element_power')));
            $resists = [];
            foreach (Element::cases() as $element) {
                $value = max(0, min(600, (int) $request->input('element_resists.'.$element->value, 0)));
                if ($value > 0) {
                    $resists[$element->value] = $value;
                }
            }
            $monster->element_resists = $resists === [] ? null : $resists;
        }

        $rawPassiveType = $request->input('passive_type');
        $monster->passive_type = $rawPassiveType ? CombatPassiveType::from($rawPassiveType) : null;
        $monster->passive_value = $monster->passive_type !== null && $request->filled('passive_value')
            ? max(0, min(255, (int) $request->input('passive_value')))
            : null;

        $monster->exp = (int) $request->input('exp', 0);
        $monster->min_money = (int) $request->input('min_money', 0);
        $monster->max_money = (int) $request->input('max_money', 0);
        $monster->is_boss = (bool) $request->input('is_boss', false);
        if ($request->has('mute_defeat_announcement')) {
            $monster->mute_defeat_announcement = $request->boolean('mute_defeat_announcement');
        }
        $monster->does_not_regenerate_hp = $request->boolean('does_not_regenerate_hp', $monster->is_boss);
        $monster->is_training_dummy = $request->boolean('is_training_dummy');
        $monster->respawn_min_minutes = $request->filled('respawn_min_minutes') ? (int) $request->input('respawn_min_minutes') : null;
        $monster->respawn_max_minutes = $request->filled('respawn_max_minutes') ? (int) $request->input('respawn_max_minutes') : null;
        $monster->respawn_at = $request->filled('respawn_at') ? $request->input('respawn_at') : null;

        if ($request->hasFile('image')) {
            $oldImage = $monster->getRawOriginal('image');
            $monster->image = $this->storeImage($request->file('image'));
            $this->deleteStorageImage($oldImage);
        } elseif ($request->boolean('delete_image')) {
            $this->deleteStorageImage($monster->getRawOriginal('image'));
            $monster->image = null;
        }

        if ($request->hasFile('thumbnail')) {
            $oldThumbnail = $monster->getRawOriginal('thumbnail');
            $monster->thumbnail = $this->imageStorage->storeOnPublicDisk($request->file('thumbnail'), 'monsters/thumbnails');
            $this->deleteStorageImage($oldThumbnail);
        } elseif ($request->boolean('delete_thumbnail')) {
            $this->deleteStorageImage($monster->getRawOriginal('thumbnail'));
            $monster->thumbnail = null;
        }
    }

    private function storeImage(UploadedFile $file): string
    {
        return $this->imageStorage->storeOnPublicDisk($file, 'monsters');
    }

    /** Способность из справочника задаёт тип механики; без неё — тип выбран напрямую (старые записи). */
    private function syncMechanicAbility(BossMechanic $mechanic, Request $request): void
    {
        $request->validate([
            'boss_ability_id' => ['required_without:mechanic_type', 'nullable', 'integer', 'exists:boss_abilities,id'],
            'mechanic_type' => ['required_without:boss_ability_id', 'nullable', Rule::enum(BossMechanicType::class)],
        ]);
        $ability = $request->filled('boss_ability_id') ? BossAbility::query()->findOrFail((int) $request->input('boss_ability_id')) : null;
        $mechanic->boss_ability_id = $ability?->id;
        $mechanic->mechanic_type = $ability?->mechanic_type ?? BossMechanicType::from((string) $request->input('mechanic_type'));
    }

    private function syncMechanicImage(BossMechanic $mechanic, Request $request): void
    {
        if ($request->hasFile('image')) {
            $request->validate(['image' => ['image', 'max:4096']]);
            $oldImage = $mechanic->getRawOriginal('image');
            $mechanic->image = $this->imageStorage->storeOnPublicDisk($request->file('image'), 'boss-mechanics');
            $this->deleteStorageImage($oldImage);
        } elseif ($request->boolean('delete_image')) {
            $this->deleteStorageImage($mechanic->getRawOriginal('image'));
            $mechanic->image = null;
        }
    }
}
