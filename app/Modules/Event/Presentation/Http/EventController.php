<?php

declare(strict_types=1);

namespace App\Modules\Event\Presentation\Http;

use App\Modules\Event\Application\UseCases\GetActivityCards;
use App\Modules\Event\Application\UseCases\GetLocationWorldEvents;
use App\Modules\Event\Application\UseCases\GetPlayerMapInfluences;
use App\Modules\Event\Application\UseCases\GetWorldEventCards;
use App\Modules\Event\Domain\Enums\ActivityPeriod;
use App\Modules\Event\Presentation\ViewData\EventsViewData;
use App\Modules\Influence\Presentation\ViewData\InfluenceViewData;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class EventController
{
    public function __construct(
        private readonly GetActivityCards $getActivityCards,
        private readonly ItemTooltipCollector $tooltipCollector,
        private readonly GetWorldEventCards $getWorldEventCards,
        private readonly GetPlayerMapInfluences $getPlayerMapInfluences,
    ) {}

    public function location(Request $request, GetLocationWorldEvents $events): JsonResponse
    {
        $locationEvents = $events->execute($request->user());

        return response()->json(['events' => $locationEvents])->header('Cache-Control', 'no-store');
    }

    public function index(Request $request): View|JsonResponse
    {
        $mode = (string) $request->query('mode', 'events');
        if (! in_array($mode, ['events', 'events_future', 'events_my', 'influence', 'activity', 'rewards'], strict: true)) {
            $mode = 'events';
        }

        $period = ActivityPeriod::tryFrom((string) $request->query('group', 'daily')) ?? ActivityPeriod::DAILY;
        $activities = $mode === 'activity' ? $this->getActivityCards->execute($request->user()->id, $period) : collect();
        $worldEventCards = in_array($mode, ['activity', 'rewards', 'influence'], strict: true)
            ? collect()
            : $this->getWorldEventCards->execute($request->user()->id, $mode);
        $mapInfluences = $mode === 'influence'
            ? $this->getPlayerMapInfluences->execute($request->user()->id)
            : collect();
        $rewardItemIds = $activities->pluck('rewardItemId')
            ->merge($worldEventCards->flatMap(
                fn (array $card) => $card['stage']?->targets?->pluck('share_item_id') ?? collect(),
            ))
            ->filter()
            ->unique()
            ->values();

        $rewardItems = $rewardItemIds->isEmpty()
            ? collect()
            : ShareItem::query()
                ->whereIn('id', $rewardItemIds)
                ->get();

        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy($rewardItems));

        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('event::index', [
                'mode' => $mode,
                'group' => $period->value,
                'activities' => $activities,
                'worldEventCards' => $worldEventCards,
                'mapInfluences' => $mapInfluences,
                'itemTooltipScript' => $this->tooltipCollector->renderScript(),
            ]);
        }

        $payload = [
            'kind' => 'events',
            'mode' => $mode,
            'group' => $period->value,
            'url' => route('events'),
            'exit' => ['label' => __('Вернуться'), 'url' => route('location')],
            'stateUrl' => route('events.state'),
            'serverTime' => now()->timestamp,
            'activities' => $activities->map(fn ($activity) => get_object_vars($activity) + [
                'ready' => $activity->isRewardReady(),
                'iconUrl' => asset($activity->icon),
                'rewardUrl' => route('items.info.share', ['id' => $activity->rewardItemId]),
            ])->values()->all(),
            'cards' => $worldEventCards->map(EventsViewData::card(...))->values()->all(),
            'influences' => InfluenceViewData::cards($mapInfluences),
            'tooltips' => $this->tooltipCollector->all(),
        ];

        return $request->expectsJson() ? response()->json($payload, 200, ['Cache-Control' => 'no-store']) : view('game-pages.vue', [
            'title' => __('События'),
            'entry' => 'resources/js/events/app.js',
            'payload' => $payload,
            'itemTooltips' => true,
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        $cards = $this->getWorldEventCards->execute($request->user()->id, 'events');

        return response()->json([
            'events' => $cards->map(fn (array $card): array => [
                'runId' => $card['run']->id,
                'stageId' => $card['stage']?->id,
                'stageTitle' => $card['stage']?->title,
                'stagePosition' => $card['stage']?->position,
                'stageCount' => $card['stageCount'],
                'collected' => (int) $card['run']->collected_count,
                'globalLimit' => (int) $card['stage']?->global_limit,
                'remaining' => max(0, (int) $card['stage']?->global_limit - (int) $card['run']->collected_count),
                'globalPercent' => $card['globalPercent'],
                'playerProgress' => $card['progress'],
                'playerLimit' => (int) $card['stage']?->player_limit,
                'playerPercent' => $card['playerPercent'],
                'mapInfluence' => $card['mapInfluence'],
            ])->values(),
        ])->header('Cache-Control', 'no-store');
    }
}
