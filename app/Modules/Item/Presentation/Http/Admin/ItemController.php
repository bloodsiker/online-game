<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkill;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkillBook;
use App\Modules\Player\Domain\Enums\PlayerStatKey;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestReward;
use App\Modules\Share\Application\UseCases\Admin\DeleteShareItem;
use App\Modules\Share\Domain\Enums\GatheringToolFamily;
use App\Modules\Share\Domain\Enums\ItemEffectType;
use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Domain\Enums\ShareItemRequirementType;
use App\Modules\Share\Domain\Enums\ShareItemSlot;
use App\Modules\Share\Domain\Enums\ShareItemStatType;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareRecipe;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ItemController extends Controller
{
    private readonly ItemFormFiller $form;

    public function __construct(?ItemFormFiller $form = null)
    {
        $this->form = $form ?? new ItemFormFiller;
    }

    public function list(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'type' => (string) $request->query('type', ''),
            'rarity' => (string) $request->query('rarity', ''),
            'slot' => (string) $request->query('slot', ''),
        ];

        $listItems = ShareItem::query()
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $search = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['q']).'%';
                $query->where(function ($query) use ($search): void {
                    $query->searchTranslations($search, ['name', 'description']);
                });
            })
            ->when(ShareItemType::tryFrom($filters['type']) !== null, fn ($query) => $query->where('type', $filters['type']))
            ->when(ItemRarity::tryFrom($filters['rarity']) !== null, fn ($query) => $query->where('rarity', $filters['rarity']))
            ->when(ShareItemSlot::tryFrom($filters['slot']) !== null, fn ($query) => $query->where('slot', $filters['slot']))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $types = ShareItemType::cases();
        $rarities = ItemRarity::cases();
        $slots = ShareItemSlot::cases();

        return view('admin.item.list', compact('listItems', 'filters', 'types', 'rarities', 'slots'));
    }

    public function create(): View
    {
        $skills = Skill::orderBy('name->ru')->get();
        $toolFamilies = GatheringToolFamily::cases();
        $magicSkills = MagicSkill::orderBy('name->ru')->get(['id', 'name'])->mapWithKeys(fn (MagicSkill $skill): array => [$skill->id => $skill->name]);
        $claimedMagicSkillIds = MagicSkillBook::pluck('magic_skill_id')->all();
        $debuffEffects = Effect::query()->where('type', 'debuff')->orderBy('name->ru')->get();

        return view('admin.item.create', compact('skills', 'toolFamilies', 'magicSkills', 'claimedMagicSkillIds', 'debuffEffects'));
    }

    public function store(Request $request): RedirectResponse
    {
        $item = new ShareItem;
        $bookError = $this->form->save($item, $request);

        if ($item->type === ShareItemType::RECIPE) {
            ShareRecipe::firstOrCreate(['share_item_id' => $item->id], [
                'kraft_item_id' => null,
                'percent' => 100,
            ]);
        }

        if ($bookError !== null) {
            return redirect()->route('admin.item.info', ['item' => $item->id])->with('error', $bookError);
        }

        return redirect()->route('admin.item.info', ['item' => $item->id])
            ->with('success', 'Предмет создан.');
    }

    public function info(Request $request, ShareItem $item): mixed
    {
        if ($request->isMethod('POST')) {
            $bookError = $this->form->save($item, $request);
            if ($bookError !== null) {
                return redirect()->back()->with('error', $bookError);
            }

            return redirect()->back()->with('success', 'Сохранено.');
        }

        $item->load([
            'recipe',
            'recipe.items',
            'recipe.kraftItem',
            'stats',
            'effects',
            'buffs.effect',
            'useLimit',
            'lockConfig',
            'lockpickConfig',
            'instantReward',
            'debuffs.effect',
            'requirements.skill',
            'magicSkillBook',
            'rarityUpgradeTarget',
            'rarityUpgradeMaterials',
            'artifactUpgradeConfig.materials',
            'itemHasItems' => fn ($query) => $query->orderBy('share_items.name->ru'),
            'lockConfig.trapEffect',
        ]);

        if ($item->type === ShareItemType::TREASURE_MAP) {
            $item->load('treasureMapConfig');
        }
        $skills = Skill::orderBy('name->ru')->get();
        $toolFamilies = GatheringToolFamily::cases();
        $magicSkills = MagicSkill::orderBy('name->ru')->get(['id', 'name'])->mapWithKeys(fn (MagicSkill $skill): array => [$skill->id => $skill->name]);
        $claimedMagicSkillIds = MagicSkillBook::where('share_item_id', '!=', $item->id)->pluck('magic_skill_id')->all();
        $statTypes = ShareItemStatType::cases();
        $effectTypes = ItemEffectType::cases();
        $requirementTypes = ShareItemRequirementType::cases();
        $playerStatKeys = PlayerStatKey::cases();
        $rarities = ItemRarity::cases();
        $buffEffects = Effect::query()->where('type', 'buff')->orderBy('name->ru')->get();
        $debuffEffects = Effect::query()->where('type', 'debuff')->orderBy('name->ru')->get();
        $upgradeTargets = ShareItem::query()
            ->whereKeyNot($item->id)
            ->orderBy('name->ru')
            ->get(['id', 'name', 'type', 'rarity']);

        return view('admin.item.info', compact('item', 'skills', 'toolFamilies', 'magicSkills', 'claimedMagicSkillIds', 'statTypes', 'effectTypes', 'requirementTypes', 'playerStatKeys', 'rarities', 'buffEffects', 'debuffEffects', 'upgradeTargets'));
    }

    public function drop(ShareItem $item): View
    {
        $item->load([
            'monsters' => fn ($query) => $query
                ->orderBy('monsters.name->ru')
                ->orderBy('monsters.lvl')
                ->orderBy('monsters.id'),
        ]);

        return view('admin.item.drop', compact('item'));
    }

    public function quests(ShareItem $item): View
    {
        $objectiveUsages = QuestObjective::query()
            ->with([
                'quest' => fn ($query) => $query->without('objectives'),
                'stage',
            ])
            ->where(function ($query) use ($item): void {
                $query->where('share_item_id', $item->id)
                    ->orWhere(function ($query) use ($item): void {
                        $query->where('target_type', 'item')
                            ->where('target_id', $item->id);
                    });
            })
            ->orderBy('quest_id')
            ->orderBy('stage_id')
            ->orderBy('id')
            ->get();

        $rewardUsages = QuestReward::query()
            ->with(['quest' => fn ($query) => $query->without('objectives')])
            ->where('share_item_id', $item->id)
            ->orderBy('quest_id')
            ->orderBy('id')
            ->get();

        return view('admin.item.quests', compact('item', 'objectiveUsages', 'rewardUsages'));
    }

    public function duplicate(ShareItem $item): RedirectResponse
    {
        $item->load([
            'stats',
            'effects',
            'buffs',
            'useLimit',
            'debuffs',
            'requirements',
            'recipe.items',
            'itemHasItems',
            'magicSkillBook',
            'instantReward',
        ]);

        $copy = DB::transaction(function () use ($item): ShareItem {
            $copy = $item->replicate();
            foreach ($item->getTranslations('name') as $locale => $name) {
                $copy->setTranslation('name', $locale, $name.' (копия)');
            }
            if ($copy->type === ShareItemType::TREASURE_MAP) {
                $copy->is_active = false;
            }
            $copy->save();

            foreach ($item->stats as $stat) {
                $copy->stats()->save($stat->replicate());
            }

            foreach ($item->effects as $effect) {
                $copy->effects()->save($effect->replicate());
            }

            foreach ($item->buffs as $buff) {
                $copy->buffs()->save($buff->replicate());
            }

            if ($item->useLimit !== null) {
                $copy->useLimit()->save($item->useLimit->replicate());
            }

            if ($item->lockConfig !== null) {
                $copy->lockConfig()->save($item->lockConfig->replicate());
            }

            if ($item->instantReward !== null) {
                $copy->instantReward()->save($item->instantReward->replicate());
            }

            foreach ($item->debuffs as $debuff) {
                $copy->debuffs()->save($debuff->replicate());
            }

            foreach ($item->requirements as $requirement) {
                $copy->requirements()->save($requirement->replicate());
            }

            if ($item->recipe !== null) {
                $recipe = $item->recipe->replicate();
                $recipe->share_item_id = $copy->id;
                $recipe->save();

                $recipe->items()->sync($item->recipe->items->mapWithKeys(
                    fn (ShareItem $ingredient): array => [$ingredient->id => ['count' => $ingredient->pivot->count, 'sort_order' => $ingredient->pivot->sort_order]],
                )->all());
            }

            $copy->itemHasItems()->sync($item->itemHasItems->mapWithKeys(
                fn (ShareItem $containedItem): array => [$containedItem->id => [
                    'min_count' => $containedItem->pivot->min_count,
                    'max_count' => $containedItem->pivot->max_count,
                    'drop_chance' => $containedItem->pivot->drop_chance,
                ]],
            )->all());

            return $copy;
        });

        $message = 'Предмет скопирован вместе с его характеристиками, эффектами, бафами, дебаффами, требованиями и составом.';
        if ($copy->type === ShareItemType::TREASURE_MAP) {
            $message .= ' Копия карты неактивна: создайте для неё настройки поиска перед активацией.';
        }
        if ($item->magicSkillBook !== null) {
            $message .= ' Привязка к заклинанию не скопирована: одно заклинание может быть связано только с одной книгой.';
        }

        return redirect()->route('admin.item.info', $copy->id)->with('success', $message);
    }

    public function destroy(ShareItem $item, DeleteShareItem $deleteItem): RedirectResponse
    {
        $name = $item->name;

        if (! $deleteItem->execute($item)) {
            return redirect()->back()->with('error', 'Нельзя удалить предмет «'.$name.'»: он используется в игровых настройках. Сначала удалите связанные записи или отключите предмет.');
        }

        return redirect()->route('admin.items')->with('success', 'Предмет «'.$name.'» удалён.');
    }
}
