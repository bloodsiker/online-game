<?php

declare(strict_types=1);

namespace App\Modules\Player\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Event\Application\UseCases\GetPlayerMapInfluences;
use App\Modules\Influence\Application\UseCases\GetMapInfluenceDetails;
use App\Modules\Influence\Presentation\ViewData\InfluenceViewData;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Player\Application\UseCases\AllocateStats;
use App\Modules\Player\Application\UseCases\GetCharacter;
use App\Modules\Player\Application\UseCases\GetProfessionsPage;
use App\Modules\Player\Presentation\ViewData\CharacterStatsViewData;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CharacterController extends Controller
{
    public function __construct(
        private readonly GetCharacter $getCharacter,
        private readonly AllocateStats $allocateStats,
        private readonly GetProfessionsPage $getProfessionsPage,
        private readonly GetPlayerMapInfluences $getPlayerMapInfluences,
        private readonly GetMapInfluenceDetails $getMapInfluenceDetails,
        private readonly ItemTooltipCollector $tooltipCollector,
    ) {}

    public function index(Request $request): View
    {
        $player = Auth::user()->player;
        $character = $this->getCharacter->execute($player);
        $group = $request->input('group', 'character');

        return view('player::index', compact('character', 'group'));
    }

    public function point(): View
    {
        $player = Auth::user()->player;
        $character = $this->getCharacter->execute($player);

        return view('player::points', compact('character'));
    }

    public function professions(Request $request): View
    {
        $page = $this->getProfessionsPage->execute(
            Auth::user()->player,
            $request->integer('profession') ?: null,
        );

        $itemIds = collect($page['professions'])
            ->flatMap(static fn (array $profession): array => [
                ...array_column($profession['recipes'] ?? [], 'shareItemId'),
                ...array_column($profession['recipes'] ?? [], 'resultShareItemId'),
                ...array_column($profession['gatheredResources'] ?? [], 'shareItemId'),
            ])
            ->filter()
            ->unique()
            ->values();
        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy(
            $itemIds->isEmpty() ? collect() : ShareItem::query()->whereIn('id', $itemIds)->get(),
        ));
        if ($request->boolean('plain')) {
            return view('player::professions', ['page' => $page, 'itemTooltipScript' => $this->tooltipCollector->renderScript()]);
        }

        return view('game-pages.vue', [
            'title' => __('Профессии'),
            'entry' => 'resources/js/professions/app.js',
            'payload' => $page + ['tooltips' => $this->tooltipCollector->all(), 'itemInfoBase' => url('/item/info/s')],
            'itemTooltips' => true,
            'navigation' => 'player::partials.tabs',
            'navigationData' => ['group' => 'professions'],
        ]);
    }

    public function influence(Request $request): View|JsonResponse
    {
        $mapInfluences = $this->getPlayerMapInfluences->execute($request->user()->id);
        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('player::influence', compact('mapInfluences'));
        }

        return $this->influencePage($request, ['kind' => 'list', 'cards' => InfluenceViewData::cards($mapInfluences)]);
    }

    public function influenceDetails(Request $request, Map $map): View|JsonResponse
    {
        $page = $this->getMapInfluenceDetails->execute($request->user()->id, $map);
        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('player::influence-details', compact('page'));
        }

        return $this->influencePage($request, ['kind' => 'detail'] + InfluenceViewData::detail($page));
    }

    private function influencePage(Request $request, array $payload): View|JsonResponse
    {
        return $request->expectsJson() ? response()->json($payload, 200, ['Cache-Control' => 'no-store']) : view('game-pages.vue', [
            'title' => __('Влияние'),
            'entry' => 'resources/js/influence/app.js',
            'payload' => $payload,
            'navigation' => 'player::partials.tabs',
            'navigationData' => ['group' => 'influence'],
        ]);
    }

    public function pointSave(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->toArray();
        $player = Auth::user()->player;

        $statKeys = ['strength', 'intuition', 'agility', 'intelligence', 'wisdom', 'endurance'];
        $stats = array_map('intval', array_intersect_key($data, array_flip($statKeys)));

        try {
            $result = $this->allocateStats->execute($player, $stats);
        } catch (\DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
            }
            session()->flash('message', $e->getMessage());

            return redirect()->back();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Характеристики изменены.',
                'free_stats' => $result->freeStats,
                'strength' => $result->strength,
                'intuition' => $result->intuition,
                'agility' => $result->agility,
                'intelligence' => $result->intelligence,
                'wisdom' => $result->wisdom,
                'endurance' => $result->endurance,
                'character_stats' => CharacterStatsViewData::from($this->getCharacter->execute($player)),
            ])->header('Cache-Control', 'private, no-store');
        }

        session()->flash('message', 'Характеристики изменены.');

        return redirect()->route('character');
    }
}
