<?php

declare(strict_types=1);

namespace App\Modules\Quest\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Npc\Infrastructure\Persistence\Models\Npc;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Quest\Application\Services\QuestActionTransaction;
use App\Modules\Quest\Application\Services\QuestProgressService;
use App\Modules\Quest\Application\Services\QuestTargetInfoService;
use App\Modules\Quest\Application\UseCases\CancelClanQuest;
use App\Modules\Quest\Application\UseCases\CancelQuest;
use App\Modules\Quest\Application\UseCases\CompleteQuest;
use App\Modules\Quest\Application\UseCases\TakeQuest;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Domain\Enums\QuestType;
use App\Modules\Quest\Domain\Services\QuestStageRuntimeService;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestDialogue;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestPlayer;
use App\Modules\Quest\Presentation\Services\QuestDetailPagePresenter;
use App\Modules\Quest\Presentation\Services\QuestListPagePresenter;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class QuestController extends Controller
{
    public function __construct(
        private readonly QuestStageRuntimeService $questStageRuntimeService,
        private readonly QuestProgressService $questProgressService,
        private readonly QuestTargetInfoService $questTargetInfoService,
        private readonly QuestListPagePresenter $listPresenter,
        private readonly QuestDetailPagePresenter $detailPresenter,
        private readonly QuestActionTransaction $actions,
        private readonly CompleteQuest $completeQuest,
        private readonly TakeQuest $takeQuest,
        private readonly CancelQuest $cancelQuest,
        private readonly CancelClanQuest $cancelClanQuest,
        private readonly PlayerStatService $statService,
    ) {}

    public function list(Request $request)
    {
        $user = Auth::user();
        $player = $user->player;
        $tab = $request->input('tab', 'started');

        $clanQuestProgress = null;
        $clanQuests = collect();

        if ($tab === 'clan') {
            $clanMembership = $user->clanMembership;
            if ($clanMembership) {
                $clanQuests = QuestClanProgress::where('clan_id', $clanMembership->clan_id)
                    ->orderByDesc('id')
                    ->with('clan', 'quest.rewards.itemInfo', 'quest.rewards.location', 'quest.stages.objectives', 'quest.dialogues', 'objectives.questObjective', 'currentStage', 'user')
                    ->paginate(20)
                    ->withQueryString();
                $clanQuestProgress = QuestClanProgress::where('clan_id', $clanMembership->clan_id)
                    ->where('status', QuestPlayerStatus::IN_PROGRESS)
                    ->with('quest', 'objectives.questObjective', 'currentStage')
                    ->first();
            }

            return $this->listResponse($request, compact('tab', 'clanQuests', 'clanQuestProgress')
                + ['quests' => collect(), 'questIds' => '']);
        }

        $query = QuestPlayer::where('player_id', $player->id)
            ->orderByDesc('id');

        if ($tab === 'repeatable') {
            $query->whereHas('quest', fn ($q) => $q->where('type', QuestType::REPEATABLE));
        } elseif ($tab === 'completed') {
            $query->where('status', QuestPlayerStatus::COMPLETED)
                ->whereHas('quest', fn ($q) => $q->whereNotIn('type', [QuestType::REPEATABLE, QuestType::CLAN]));
        } else {
            $tab = 'started';
            $query->where('status', QuestPlayerStatus::IN_PROGRESS)
                ->whereHas('quest', fn ($q) => $q->whereNotIn('type', [QuestType::REPEATABLE, QuestType::CLAN]));
        }

        $quests = $query->with('quest.rewards.itemInfo', 'quest.rewards.location', 'quest.stages.objectives', 'quest.objectives.map', 'quest.dialogues', 'currentStage')->paginate(20)->withQueryString();
        $questIds = $quests->pluck('id')->implode(',');
        $targetInfo = $tab === 'completed'
            ? ['objectives' => [], 'turnIn' => []]
            : $this->questTargetInfoService->build($quests->getCollection());
        // «Кто выдал квест» — на вкладках завершённых и повторяемых.
        if (in_array($tab, ['completed', 'repeatable'], true)) {
            $targetInfo['givers'] = $this->questTargetInfoService->givers($quests->getCollection());
        }

        return $this->listResponse($request, compact('quests', 'questIds', 'tab', 'targetInfo')
            + ['clanQuests' => collect(), 'clanQuestProgress' => null]);
    }

    private function listResponse(Request $request, array $data): mixed
    {
        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('quest::list', $data);
        }
        $page = $this->listPresenter->present($data);

        return $request->expectsJson() ? response()->json($page) : view('quest::vue-list', compact('page'));
    }

    public function quest($id, Request $request)
    {
        // stages + objectives.map: firstStage()/hasStages() и карта в view
        // работают по уже загруженным связям без лишних exists()/lazy-запросов.
        $quest = Quest::with('rewards.itemInfo', 'rewards.location', 'rewards.reputation', 'dialogues', 'stages', 'objectives.map')->find($id);
        $npc = Npc::find($request->integer('npc'));
        // Квест открывается только у NPC (ссылка ?npc=); без него — 404, а не 500 на $npc->id ниже.
        abort_if($npc === null, 404);
        $user = Auth::user();
        $player = $user->player;

        $questPlayer = null;
        // --- CLAN QUEST ---
        if ($quest->isClan()) {
            $clanMembership = $user->clanMembership;
            $clanProgress = null;

            if ($clanMembership) {
                $clanProgress = QuestClanProgress::where('clan_id', $clanMembership->clan_id)
                    ->where('quest_id', $quest->id)
                    ->where('status', QuestPlayerStatus::IN_PROGRESS)
                    ->with('objectives.questObjective')
                    ->first();
            }

            $inProgress = $clanProgress !== null;
            $isAcceptor = $clanProgress && (int) $clanProgress->user_id === $user->id;
            $progressMap = [];

            if ($clanProgress) {
                foreach ($clanProgress->objectives as $co) {
                    $progressMap[$co->quest_objective_id] = $co->questObjective->type === 'deliver'
                        ? $co->questObjective->required_amount
                        : $co->amount;
                }
            }

            if ($clanProgress && $clanProgress->current_stage_id !== null) {
                $visibleObjectives = $quest->objectives->where('stage_id', $clanProgress->current_stage_id);
                $currentStage = $clanProgress->currentStage;
                $stageComplete = $clanProgress->isCurrentStageComplete();
                $correctNpc = $currentStage && $currentStage->complete_npc_id == $npc->id;
                $canComplete = $isAcceptor && $stageComplete && $correctNpc;
            } else {
                $firstStage = $quest->firstStage();
                $visibleObjectives = $firstStage
                    ? $quest->objectives->where('stage_id', $firstStage->id)
                    : $quest->objectives;
                $currentStage = $firstStage;
                $allDone = $clanProgress && $clanProgress->isAllObjectivesComplete();
                $correctNpc = (int) $quest->complete_npc_id === $npc->id;
                $canComplete = $isAcceptor && $allDone && $correctNpc;
            }

            // Can accept: in clan, this user has no active clan quest already
            $canAccept = $clanMembership && ! $inProgress && ! QuestClanProgress::where('user_id', $user->id)
                ->where('status', QuestPlayerStatus::IN_PROGRESS)
                ->exists();
            $stageMessage = $this->questStageRuntimeService->messageFor($clanProgress);

            [$dialoguePage, $dialogueNextUrl, $showObjectives] = $this->resolveDialoguePage($quest, $inProgress, $request, $npc?->id);

            return $this->renderQuestPage($request, compact(
                'quest', 'npc', 'inProgress', 'visibleObjectives', 'currentStage',
                'canComplete', 'progressMap', 'clanProgress', 'isAcceptor', 'canAccept',
                'dialoguePage', 'dialogueNextUrl', 'showObjectives', 'stageMessage', 'questPlayer'
            ));
        }

        // --- PERSONAL QUEST ---
        $this->questProgressService->syncBackpackItemObjectives($player);
        $questPlayer = QuestPlayer::where('player_id', $player->id)
            ->where('quest_id', $quest->id)
            ->where('status', QuestPlayerStatus::IN_PROGRESS)
            ->with('objectives.questObjective')
            ->first();

        $inProgress = $questPlayer !== null;

        $progressMap = [];
        if ($questPlayer) {
            foreach ($questPlayer->objectives as $po) {
                $progressMap[$po->quest_objective_id] = $po->questObjective->type === 'deliver'
                    ? $po->questObjective->required_amount
                    : $po->amount;
            }
        }

        if ($questPlayer && $questPlayer->current_stage_id !== null) {
            $visibleObjectives = $quest->objectives->where('stage_id', $questPlayer->current_stage_id);
            $currentStage = $questPlayer->currentStage;
            $stageComplete = $questPlayer->isCurrentStageComplete();
            $correctNpc = $currentStage && $currentStage->complete_npc_id == $npc->id;
            $canComplete = $stageComplete && $correctNpc;
        } else {
            $firstStage = $quest->firstStage();
            $visibleObjectives = $firstStage
                ? $quest->objectives->where('stage_id', $firstStage->id)
                : $quest->objectives;
            $currentStage = $firstStage;
            $allDone = $questPlayer && $questPlayer->isAllObjectivesComplete();
            $correctNpc = (int) $quest->complete_npc_id === $npc->id;
            $canComplete = $inProgress && $allDone && $correctNpc;
        }

        $clanProgress = null;
        $isAcceptor = false;
        $canAccept = true;
        $stageMessage = $this->questStageRuntimeService->messageFor($questPlayer);

        [$dialoguePage, $dialogueNextUrl, $showObjectives] = $this->resolveDialoguePage($quest, $inProgress, $request, $npc?->id);

        return $this->renderQuestPage($request, compact(
            'quest', 'npc', 'inProgress', 'visibleObjectives', 'currentStage',
            'canComplete', 'progressMap', 'clanProgress', 'isAcceptor', 'canAccept',
            'dialoguePage', 'dialogueNextUrl', 'showObjectives', 'stageMessage', 'questPlayer'
        ));
    }

    private function renderQuestPage(Request $request, array $data): mixed
    {
        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('quest::quest', $data);
        }

        $page = $this->detailPresenter->present($data);
        if ($request->expectsJson()) {
            return response()->json($page);
        }

        return view('quest::vue-detail', compact('page'));
    }

    /**
     * До принятия — реплики показываются по одной, цели скрыты кроме последней (не спойлерим раньше времени).
     * После принятия — если реплики есть, для контекста просто показываем последнюю (без пагинации/кнопки —
     * та часть шаблона, где используется $nextUrl, рендерится только пока квест не принят); если реплик
     * нет — ничего не меняем, шаблон сам возьмёт $quest->description.
     *
     * Реплика с npc_id=null видна на странице любого NPC (старые многостраничные монологи
     * одного персонажа). Реплика с заполненным npc_id видна только на странице этого NPC —
     * иначе, например, финальная реплика NPC, принимающего квест, "утекала" бы в пагинацию
     * у стартового NPC ещё до принятия задания.
     *
     * @return array{0: ?QuestDialogue, 1: ?string, 2: bool}
     */
    private function resolveDialoguePage(Quest $quest, bool $inProgress, Request $request, ?int $npcId): array
    {
        $dialogues = $quest->dialogues
            ->filter(fn (QuestDialogue $d) => $d->npc_id === null || $d->npc_id === $npcId)
            ->values();

        if ($dialogues->isEmpty()) {
            return [null, null, true];
        }

        if ($inProgress) {
            return [$dialogues->last(), null, true];
        }

        $page = max(1, min($dialogues->count(), $request->integer('page', 1)));
        $currentDialogue = $dialogues->get($page - 1);
        $isLast = $page >= $dialogues->count();

        $nextUrl = $isLast
            ? route('quest.take', ['id' => $quest->id, 'npc' => $npcId])
            : route('quest', ['id' => $quest->id, 'npc' => $npcId, 'page' => $page + 1]);

        return [$currentDialogue, $nextUrl, $isLast];
    }

    public function cancelQuest(int $id): mixed
    {
        $progress = QuestPlayer::whereKey($id)->where('player_id', Auth::user()->player_id)->firstOrFail();

        $result = $this->actions->run(Auth::user(), $progress->quest,
            fn (User $user) => $this->cancelQuest->execute($user, $id));

        if ($result->resetReputationOfferId !== null) {
            session()->forget('rep_offer_'.Auth::user()->player_id.'_'.$result->resetReputationOfferId);
        }

        if (request()->expectsJson()) {
            return response()->json(['message' => __('Квест отменён.')]);
        }

        return redirect()->route('quests')->with('quest_success', 'Квест отменён.');
    }

    public function cancelClanQuest($id, Request $request)
    {
        $progress = QuestClanProgress::findOrFail($id);

        $result = $this->actions->run(Auth::user(), $progress->quest,
            fn (User $user) => $this->cancelClanQuest->execute($user, (int) $id));

        if ($result->failed()) {
            return $request->expectsJson()
                ? response()->json(['message' => __($result->error)], $result->status)
                : redirect()->back()->with('quest_error', $result->error);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('Клановый квест отменён.')]);
        }

        $npcId = $request->integer('npc');
        $redirect = $npcId ? redirect()->route('npc', ['id' => $npcId]) : redirect()->route('quests', ['tab' => 'clan']);

        return $redirect->with('quest_success', 'Клановый квест отменён.');
    }

    public function take($id, Request $request)
    {
        $quest = Quest::findOrFail($id);

        $outcome = $this->actions->run(Auth::user(), $quest,
            fn (User $user) => $this->takeQuest->execute($user, Quest::findOrFail($id)));
        $result = redirect()->route('npc', ['id' => $request->integer('npc')]);
        if ($outcome->failed()) {
            $result->with('quest_error', $outcome->error);
        }

        if ($request->expectsJson()) {
            $pageResponse = $this->quest($id, $request);
            $page = $pageResponse instanceof JsonResponse ? $pageResponse->getData(true) : [];

            return response()->json([
                'page' => $page,
                'message' => session('quest_error') ?? session('quest_success'),
                'success' => ! session()->has('quest_error'),
            ]);
        }

        return $result;
    }

    public function complete($id, Request $request): mixed
    {
        $data = $request->validate(['progress_id' => 'required|integer|min:1', 'revision' => 'required|integer|min:0']);
        $quest = Quest::findOrFail($id);
        try {
            $advanced = $this->completeQuest->execute(
                user: Auth::user(), quest: $quest,
                progressId: (int) $data['progress_id'], revision: (int) $data['revision'],
            );
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->validator->errors()->first()], 422);
            }

            return redirect()->route('npc', ['id' => $request->integer('npc')])->with('quest_error', $exception->validator->errors()->first());
        }
        if ($advanced) {
            if ($request->expectsJson()) {
                return $this->quest($id, $request);
            }

            return redirect()->route('quest', ['id' => $quest->id, 'npc' => $request->integer('npc')]);
        }

        if ($request->expectsJson()) {
            $player = Auth::user()->player->fresh();
            $user = $player->user;
            $sheet = $this->statService->resolve($player);

            return response()->json([
                'completed' => true,
                'message' => 'Квест выполнен! Награда получена.',
                'nextUrl' => route('npc', ['id' => $request->integer('npc')]),
                'stats' => [
                    'experience' => $player->getPercentExp(),
                    'lvl' => $player->lvl,
                    'hp' => ['current' => $player->hp_now, 'max' => $sheet->getHpMax()],
                    'mp' => ['current' => $player->mp_now, 'max' => $sheet->getMpMax()],
                    'money' => $user->money,
                    'diamond' => $user->diamond,
                ],
            ]);
        }

        return redirect()->route('npc', ['id' => $request->integer('npc')])
            ->with('quest_success', 'Квест выполнен! Награда получена.');
    }
}
