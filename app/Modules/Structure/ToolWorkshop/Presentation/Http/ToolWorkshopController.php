<?php

declare(strict_types=1);

namespace App\Modules\Structure\ToolWorkshop\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Structure\Blacksmith\Application\UseCases\GetRarityUpgradePage;
use App\Modules\Structure\Blacksmith\Application\UseCases\UpgradeItemRarity;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Workshop\Application\UseCases\CraftProfessionItem;
use App\Modules\Structure\Workshop\Application\UseCases\GetWorkshopPage;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ToolWorkshopController extends Controller
{
    private const TAB_UPGRADE = 'upgrade';

    /**
     * Вкладка => имена навыков-профессий. Кулинар с фолбэком на Повар:
     * старое имя навыка из сидов.
     *
     * @var array<string, list<string>>
     */
    private const PROFESSION_TABS = [
        'alchemist' => ['Алхимик'],
        'cook' => ['Кулинар', 'Повар'],
        'sorcerer' => ['Колдун'],
        'jeweler' => ['Ювелир'],
        'craftsman' => ['Ремесленник'],
    ];

    private const TAB_LABELS = [
        'upgrade' => 'Улучшение',
        'alchemist' => 'Алхимик',
        'cook' => 'Кулинар',
        'sorcerer' => 'Колдун',
        'jeweler' => 'Ювелир',
        'craftsman' => 'Ремесленник',
    ];

    public function __construct(
        private readonly GetRarityUpgradePage $getRarityUpgradePage,
        private readonly UpgradeItemRarity $upgradeItemRarity,
        private readonly GetWorkshopPage $getWorkshopPage,
        private readonly CraftProfessionItem $craftProfessionItem,
    ) {}

    public function index(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $tab = (string) $request->query('tab', self::TAB_UPGRADE);
        abort_unless($tab === self::TAB_UPGRADE || isset(self::PROFESSION_TABS[$tab]), 404);

        $show = (string) $request->query('show', 'learned');
        abort_unless(in_array($show, ['learned', 'all'], true), 404);
        $page = $this->pageData($user, $id, $tab, $show);

        if ($request->expectsJson()) {
            return response()->json($page);
        }

        return view('workshop::vue-page', [
            'initialPage' => $page,
            'initialMessage' => session('message'),
            'initialError' => session('error'),
            'initialSuccess' => session('rarity_upgrade_success', false),
        ]);
    }

    public function upgrade(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $request->validate(['item_id' => ['required', 'integer']]);

        $result = $this->upgradeItemRarity->execute(
            user: $user,
            structureId: $id,
            itemId: $request->integer('item_id'),
            expectedStructureType: Structure::TYPE_TOOL_WORKSHOP,
            expectedItemType: ShareItemType::TOOL,
        );

        if ($request->expectsJson()) {
            $user->refresh();

            return response()->json([
                'message' => $result->message,
                'success' => $result->success,
                'page' => $this->pageData($user, $id, self::TAB_UPGRADE, 'learned'),
            ]);
        }

        session()->flash('message', $result->message);
        session()->flash('rarity_upgrade_success', $result->success);

        return redirect()->route('tool_workshop', ['id' => $id]);
    }

    public function craft(Request $request, int $id, int $recipe): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $tab = (string) $request->query('tab', self::TAB_UPGRADE);
        abort_unless(isset(self::PROFESSION_TABS[$tab]), 404);

        $result = $this->craftProfessionItem->execute(
            user: $user,
            structureId: $id,
            recipeId: $recipe,
            expectedStructureType: Structure::TYPE_TOOL_WORKSHOP,
        );

        $params = ['id' => $id, 'tab' => $tab];
        if ($request->query('show') === 'all') {
            $params['show'] = 'all';
        }

        if ($request->expectsJson()) {
            $user->refresh();

            return response()->json([
                'message' => $result->message,
                'success' => $result->ok,
                'page' => $this->pageData($user, $id, $tab, $params['show'] ?? 'learned'),
            ]);
        }

        return redirect()
            ->route('tool_workshop', $params)
            ->with($result->ok ? 'message' : 'error', $result->message);
    }

    private function pageData(User $user, int $id, string $tab, string $show): array
    {
        $tabs = $this->tabs($id);

        if ($tab !== self::TAB_UPGRADE) {
            $data = $this->getWorkshopPage->execute(
                user: $user,
                structureId: $id,
                expectedStructureType: Structure::TYPE_TOOL_WORKSHOP,
                skillNames: self::PROFESSION_TABS[$tab],
                learnedOnly: $show === 'learned',
            );

            return [
                'kind' => 'recipes',
                'structureId' => $id,
                'structureName' => (string) $data['workshop']->name,
                'exitUrl' => route('location'),
                'money' => (int) $user->money,
                'diamonds' => (int) $user->diamond,
                'tabs' => $tabs,
                'activeTab' => $tab,
                'activeTabLabel' => self::TAB_LABELS[$tab],
                'show' => $show,
                'filter' => [
                    'learnedUrl' => route('tool_workshop', ['id' => $id, 'tab' => $tab]),
                    'allUrl' => route('tool_workshop', ['id' => $id, 'tab' => $tab, 'show' => 'all']),
                ],
                'recipes' => $data['recipes'],
                'tooltips' => $data['tooltips'],
                'craftUrlTemplate' => route('tool_workshop.craft', ['id' => $id, 'recipe' => '__recipe__']),
                'itemInfoShareUrlTemplate' => route('items.info.share', ['id' => '__item__']),
            ];
        }

        $data = $this->getRarityUpgradePage->execute(
            user: $user,
            structureId: $id,
            expectedStructureType: Structure::TYPE_TOOL_WORKSHOP,
            itemType: ShareItemType::TOOL,
        );

        return [
            'kind' => 'upgrade',
            'structureId' => $id,
            'structureName' => (string) $data->blacksmith->name,
            'exitUrl' => route('location'),
            'money' => (int) $user->money,
            'diamonds' => (int) $user->diamond,
            'tabs' => $tabs,
            'activeTab' => self::TAB_UPGRADE,
            'activeTabLabel' => self::TAB_LABELS[self::TAB_UPGRADE],
            'items' => $data->items,
            'tooltips' => $data->tooltips,
            'upgradeUrl' => route('tool_workshop.upgrade.process', ['id' => $id]),
            'itemInfoShareUrlTemplate' => route('items.info.share', ['id' => '__item__']),
            'itemInfoUserUrlTemplate' => route('items.info', ['id' => '__item__']),
            'emptyMessage' => 'В рюкзаке нет инструментов с настроенным апгрейдом ранга.',
            'upgradeHint' => 'Выберите инструмент для повышения ранга. Инструмент должен находиться в рюкзаке.',
        ];
    }

    /** @return list<array{key: string, label: string, route: string, width: int}> */
    private function tabs(int $id): array
    {
        $tabs = [[
            'key' => self::TAB_UPGRADE,
            'label' => self::TAB_LABELS[self::TAB_UPGRADE],
            'route' => route('tool_workshop', ['id' => $id]),
            'width' => 90,
        ]];

        foreach (self::PROFESSION_TABS as $key => $skillNames) {
            $tabs[] = [
                'key' => $key,
                'label' => self::TAB_LABELS[$key],
                'route' => route('tool_workshop', ['id' => $id, 'tab' => $key]),
                'width' => 80,
            ];
        }

        return $tabs;
    }
}
