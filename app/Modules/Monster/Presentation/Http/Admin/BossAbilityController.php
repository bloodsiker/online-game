<?php

declare(strict_types=1);

namespace App\Modules\Monster\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Battle\Domain\Enums\BossMechanicType;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossAbility;
use App\Modules\Share\Application\Services\ContentTranslationEditor;
use App\Services\Media\AdminImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Справочник способностей боссов: имя, описание, иконка и пресет конфига. */
class BossAbilityController extends Controller
{
    public function __construct(private readonly AdminImageStorage $imageStorage) {}

    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $type = BossMechanicType::tryFrom((string) $request->query('type', ''));

        $abilities = BossAbility::query()
            ->withCount('mechanics')
            ->when($query !== '', function ($builder) use ($query): void {
                $search = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $query).'%';
                $builder->where(fn ($builder) => $builder
                    ->searchTranslations($search, ['name'])
                    ->orWhere('slug', 'like', $search));
            })
            ->when($type !== null, fn ($builder) => $builder->where('mechanic_type', $type->value))
            ->orderBy('mechanic_type')
            ->orderBy('id')
            ->get();

        return view('admin.boss_ability.index', [
            'abilities' => $abilities,
            'types' => BossMechanicType::cases(),
            'filters' => ['q' => $query, 'type' => $type?->value ?? ''],
        ]);
    }

    public function create(): View
    {
        return $this->formView(new BossAbility);
    }

    public function store(Request $request, ContentTranslationEditor $translationEditor): RedirectResponse
    {
        $ability = new BossAbility;
        $this->save($ability, $request, $translationEditor);

        return redirect()->route('admin.boss_ability.edit', $ability)->with('success', 'Способность создана.');
    }

    public function edit(BossAbility $bossAbility): View
    {
        return $this->formView($bossAbility);
    }

    public function update(Request $request, BossAbility $bossAbility, ContentTranslationEditor $translationEditor): RedirectResponse
    {
        $this->save($bossAbility, $request, $translationEditor);

        return redirect()->back()->with('success', 'Способность сохранена.');
    }

    public function destroy(BossAbility $bossAbility): RedirectResponse
    {
        if ($bossAbility->mechanics()->exists()) {
            return redirect()->back()->withErrors([
                'ability' => 'Способность используется у боссов — сначала замените её в их механиках.',
            ]);
        }

        $this->deleteIcon($bossAbility->getRawOriginal('icon'));
        $bossAbility->delete();

        return redirect()->route('admin.boss_abilities')->with('success', 'Способность удалена.');
    }

    private function save(BossAbility $ability, Request $request, ContentTranslationEditor $translationEditor): void
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/', Rule::unique('boss_abilities', 'slug')->ignore($ability->id)],
            'mechanic_type' => ['required', Rule::enum(BossMechanicType::class)],
            'default_config' => ['nullable', 'json'],
            'icon' => ['nullable', 'image', 'max:4096'],
        ]);
        $config = json_decode((string) ($data['default_config'] ?? ''), true);

        $translationEditor->fill($ability, $request, ['name', 'description'], ['name']);
        $ability->slug = $data['slug'];
        $ability->mechanic_type = BossMechanicType::from($data['mechanic_type']);
        $ability->default_config = is_array($config) && $config !== [] ? $config : null;

        if ($request->hasFile('icon')) {
            $oldIcon = $ability->getRawOriginal('icon');
            $ability->icon = $this->imageStorage->storeOnPublicDisk($request->file('icon'), 'boss-abilities');
            $this->deleteIcon($oldIcon);
        } elseif ($request->boolean('delete_icon')) {
            $this->deleteIcon($ability->getRawOriginal('icon'));
            $ability->icon = null;
        }

        $ability->save();
        // Тип механики у уже назначенных боссам механик следует за способностью.
        $ability->mechanics()->update(['mechanic_type' => $ability->mechanic_type->value]);
    }

    private function deleteIcon(?string $path): void
    {
        if ($path !== null && $path !== '' && ! str_starts_with($path, 'http') && ! str_starts_with($path, '/')) {
            Storage::disk('public')->delete($path);
        }
    }

    private function formView(BossAbility $ability): View
    {
        return view('admin.boss_ability.form', [
            'ability' => $ability,
            'types' => BossMechanicType::cases(),
        ]);
    }
}
