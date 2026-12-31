<?php

namespace App\Modules\Battle\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Battle\Application\DTOs\FightDTO;
use App\Modules\Battle\Application\Services\Battle\BattleOrchestrator;
use App\Modules\Battle\Application\Services\Battle\BattleService;
use App\Modules\Battle\Application\Services\Combat\FightOrchestrator;
use App\Modules\Battle\Application\UseCases\LeaveClanBossBattle;
use App\Modules\Battle\Application\UseCases\RunAway;
use App\Modules\Battle\Domain\Events\BattleUpdated;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleRound;
use App\Modules\Battle\Presentation\ViewData\BattlePageData;
use App\Modules\Dungeon\Application\Services\ClanBossService;
use App\Modules\Dungeon\Application\UseCases\ExpireDungeonSession;
use App\Modules\Player\Application\Services\FatigueService;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Prison\Application\Services\DetentionService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FightController extends Controller
{
    public function __construct(
        protected readonly BattleOrchestrator $battleOrchestrator,
        protected readonly BattleService $battleService,
        protected readonly FightOrchestrator $fightOrchestrator,
        protected readonly PlayerStatService $statService,
        protected readonly ExpireDungeonSession $expireDungeonSession,
        protected readonly LeaveClanBossBattle $leaveClanBossBattle,
        protected readonly ClanBossService $clanBossService,
        private readonly BattlePageData $pageData,
        private readonly RunAway $runAway,
        private readonly FatigueService $fatigue,
        private readonly DetentionService $detention,
    ) {}

    public function index($id)
    {
        $user = Auth::user();
        $player = $user->player;
        $battle = Battle::findOrFail($id);

        if ($this->clanBossDetailForBattle($battle) !== null) {
            return redirect()->route('fight.clan-boss', ['id' => $battle->id]);
        }

        if ($user->currentLocation !== $battle->location_id) {

        }

        $randomAttackedMonster = BattleDetail::with(['locationMonster.monster'])
            ->whereNotNull('location_monster_id')
            ->where(['battle_id' => $battle->id])
            ->where('status', 1)
            ->inRandomOrder()
            ->first();

        $lastRound = $battle->status->isFinish()
            ? BattleRound::with(['locationMonster.monster'])
                ->where('battle_id', $battle->id)
                ->orderByDesc('id')
                ->first()
            : null;

        $playerDecorator = $this->statService->resolve($player);

        $battle->loadMissing(['detailsWithMonsters.locationMonster.monster', 'detailsWithUsers.user']);
        $player->loadMissing(['user' => static fn ($query) => $query->without('player')]);

        $hitsLeft = $this->hitsLeftForClanBoss($randomAttackedMonster, $user);

        return $this->renderBattle('index', $this->pageData->battle(
            $battle, $player, $playerDecorator, $randomAttackedMonster, $lastRound, hitsLeft: $hitsLeft,
        ));
    }

    /** Лёгкое состояние боя для realtime-обновления у остальных участников. */
    public function state(int $id): JsonResponse
    {
        $userId = (int) Auth::id();
        $battle = Battle::query()->findOrFail($id);
        $battle->load(['detailsWithMonsters.locationMonster.monster', 'detailsWithUsers.user']);
        abort_unless($battle->detailsWithUsers->contains('user_id', $userId), 403);

        return response()
            ->json(['battle' => $this->pageData->state($battle, $userId)])
            ->header('Cache-Control', 'no-store');
    }

    public function clanBoss(int $id): View|RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $battle = Battle::query()->findOrFail($id);
        $detail = $this->clanBossDetailForBattle($battle);
        abort_if($detail === null, 404);

        $run = $detail->locationMonster?->clanBossStageState?->run;
        $membership = $user->clanMembership;
        abort_unless($run !== null && (int) $membership?->clan_id === (int) $run->clan_id, 404);

        $dungeon = $run->dungeon;
        $lair = Structure::query()
            ->where('type', Structure::TYPE_CLAN_BOSS)
            ->where('dungeon_id', $dungeon->id)
            ->firstOrFail();

        if ($battle->status->isActive() && (
            (int) $user->location_id !== (int) $battle->location_id
            || ! $battle->detailsWithUsers()->where('user_id', $user->id)->where('status', 1)->exists()
        )) {
            return $this->actionResponse(redirect()->route('clan_boss', ['id' => $lair->id]));
        }

        return $this->renderClanBossBattle($battle, $user, $lair);
    }

    public function attack(int $id, int $monsterId, int $action)
    {
        if ($this->clanBossAttackContext($id, $monsterId) !== null) {
            return $this->attackClanBoss($id, $monsterId, $action);
        }

        return $this->actionResponse($this->performAttack($id, $monsterId, $action, false));
    }

    public function attackClanBoss(int $id, int $monsterId, int $action): View|RedirectResponse|JsonResponse
    {
        $context = $this->clanBossAttackContext($id, $monsterId);
        abort_if($context === null, 404);

        $membership = Auth::user()->clanMembership;
        $run = $context['detail']->locationMonster?->clanBossStageState?->run;
        abort_unless($run !== null && (int) $membership?->clan_id === (int) $run->clan_id, 404);

        return $this->actionResponse($this->performAttack($id, $monsterId, $action, true));
    }

    private function performAttack(int $id, int $monsterId, int $action, bool $isClanBoss): View|RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if (! Cache::add('cd:fight:'.$user->id, 1, 1)) {
            return redirect()->route($isClanBoss ? 'fight.clan-boss' : 'fight', ['id' => $id]);
        }
        if ($this->expireDungeonSession->execute($user)) {
            session()->flash('message', __('Время в подземелье истекло! Вы возвращены к входу.'));

            return redirect()->route('location');
        }

        try {
            $fightDTO = $this->fightOrchestrator->attack($id, $monsterId, $action);
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }

            $context = $this->clanBossAttackContext($id, $monsterId);
            if ($context === null) {
                return redirect()->route('fight', ['id' => $id])->with('message', $exception->getMessage());
            }

            $lairId = (int) $context['lair']->id;
            $message = $exception->getMessage() ?: __('Удары по боссу сейчас недоступны.');
            if ($this->clanBossService->hitsLeftForBattleDetail($context['detail'], $user) === 0) {
                try {
                    $lairId = $this->leaveClanBossBattle->execute($user, $id);
                    $message = __('Вы использовали все удары. ').$message;
                } catch (\RuntimeException) {
                    // The battle may have finished between the rejected attack
                    // and the safe-exit request; still return to the lair page.
                }
            }

            return redirect()->route('clan_boss', ['id' => $lairId])->with('message', $message);
        }

        $battle = $fightDTO->getBattle();
        $round = $fightDTO->getBattleRound();
        $player = $fightDTO->getPlayer();
        $playerDecorator = $this->statService->resolve($player);

        // Свіжий юзер для в'юхи (гроші/діаманти), без каскаду player+race.
        $player->loadMissing(['user' => static fn ($query) => $query->without('player')]);

        if ($fightDTO->isPlayerDead()) {
            $this->notifyBattle((int) $battle->id, (int) $user->id);

            return $this->renderBattle('death', $this->pageData->battle($battle, $player, $playerDecorator, round: $round, result: $fightDTO));
        }

        // Учасники для side_panel одним заходом: інакше кожен моб тягне
        // monsters окремим запитом. На завершеному бою зв'язки вже
        // завантажені фініш-сервісом, loadMissing тоді нічого не робить.
        $battle->loadMissing(['detailsWithMonsters.locationMonster.monster', 'detailsWithUsers.user']);

        $randomAttackedMonster = BattleDetail::with(['locationMonster.monster'])
            ->whereNotNull('location_monster_id')
            ->where(['battle_id' => $battle->id, 'status' => 1])
            ->inRandomOrder()
            ->first();

        $hitsLeft = $this->hitsLeftForClanBoss($randomAttackedMonster, $user);

        if ($isClanBoss) {
            $context = $this->clanBossAttackContext($id, (int) ($randomAttackedMonster?->location_monster_id ?? $monsterId));
            if ($context === null) {
                return redirect()->route('fight.clan-boss', ['id' => $id]);
            }

            $run = $context['detail']->locationMonster?->clanBossStageState?->run;
            if ($battle->status->isActive() && $run !== null) {
                $batch = $this->clanBossService->playerAttackBatchStatus($run, $user);
                if ($batch['hits_left'] === 0 && $batch['cooldown_until'] !== null) {
                    try {
                        $lairId = $this->leaveClanBossBattle->execute($user, $id);
                        $this->notifyBattle($id, (int) $user->id);

                        return redirect()->route('clan_boss', ['id' => $lairId])->with('message', __(
                            'Вы использовали все удары. Пакет ударов восстановится через :duration.',
                            ['duration' => format_game_duration((int) max(0, now()->diffInSeconds($batch['cooldown_until'], false)))],
                        ));
                    } catch (\RuntimeException $exception) {
                        if ($exception instanceof \PDOException) {
                            throw $exception;
                        }

                        // Another player may have finished the boss after this round.
                        return redirect()->route('fight.clan-boss', ['id' => $id]);
                    }
                }
            }

            $this->notifyBattle($id, (int) $user->id);

            return $this->renderClanBossBattle($battle, $user, $context['lair'], $round, $fightDTO);
        }

        $this->notifyBattle((int) $battle->id, (int) $user->id);

        return $this->renderBattle('attack', $this->pageData->battle(
            $battle, $player, $playerDecorator, $randomAttackedMonster, $round, $fightDTO, hitsLeft: $hitsLeft,
        ));
    }

    public function attackMonster($id): View|RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if (! Cache::add('cd:fight:'.$user->id, 1, 1)) {
            return redirect()->route('location');
        }
        $player = $user->player;
        if ($sleepMessage = $this->fatigue->sleepMessage($player)) {
            return redirect()->route('location')->with('message', $sleepMessage);
        }

        $battle = $this->battleService->attackMonster($user->currentLocation, $id);
        if ($battle === null) {
            return redirect()->route('location')->with('message', __('Этот противник больше недоступен.'));
        }
        $this->notifyBattle((int) $battle->id, (int) $user->id);

        if ($this->clanBossDetailForBattle($battle) !== null) {
            return $this->actionResponse(redirect()->route('fight.clan-boss', ['id' => $battle->id]));
        }

        $randomAttackedMonster = BattleDetail::with(['locationMonster.monster'])
            ->where(['battle_id' => $battle->id, 'location_monster_id' => $id])
            ->where('status', 1)
            ->first();

        $playerDecorator = $this->statService->resolve($player);

        $battle->loadMissing(['detailsWithMonsters.locationMonster.monster', 'detailsWithUsers.user']);
        $player->loadMissing(['user' => static fn ($query) => $query->without('player')]);

        $hitsLeft = $this->hitsLeftForClanBoss($randomAttackedMonster, $user);

        return $this->renderBattle('index', $this->pageData->battle(
            $battle, $player, $playerDecorator, $randomAttackedMonster, hitsLeft: $hitsLeft,
        ));
    }

    public function log(int $id): Response
    {
        $battle = Battle::with(['location'])->findOrFail($id);
        $rounds = BattleRound::with(['user.player', 'locationMonster.monster', 'hits'])
            ->where('battle_id', $id)
            ->orderBy('id')
            ->get();

        $damageByUser = DB::table('battle_monster_damage')
            ->where('battle_id', $id)
            ->selectRaw('user_id, SUM(damage) as total_damage')
            ->groupBy('user_id')
            ->pluck('total_damage', 'user_id');

        $participantIds = $battle->detailsWithUsers()->pluck('user_id');
        $clanBossStageStateId = $battle->detailsWithMonsters()
            ->join('monster_on_locations', 'monster_on_locations.id', '=', 'battle_details.location_monster_id')
            ->whereNotNull('monster_on_locations.clan_boss_stage_state_id')
            ->value('monster_on_locations.clan_boss_stage_state_id');
        if ($clanBossStageStateId !== null) {
            // Урон по клановому боссу общий на этап похода и лежит в clan_boss_contributions, а не в battle_monster_damage.
            $damageByUser = DB::table('clan_boss_contributions as c')
                ->join('clan_boss_run_stages as s', fn ($join) => $join
                    ->on('s.clan_boss_run_id', '=', 'c.clan_boss_run_id')
                    ->on('s.dungeon_stage_id', '=', 'c.dungeon_stage_id'))
                ->where('s.id', $clanBossStageStateId)
                ->pluck('c.damage', 'c.user_id');
            $participantIds = $participantIds->merge($rounds->pluck('user_id'))->merge($damageByUser->keys());
        }

        $participants = User::query()->whereKey($participantIds->filter()->unique()->values()->all())->get()
            ->map(fn (User $user): array => [
                'user' => $user,
                'damage' => (int) ($damageByUser[$user->id] ?? 0),
            ])
            ->sortByDesc('damage')
            ->values();

        // Максимум HP/MP — из полного листа статов (вещи, бафы), а не базовые players.hp_max/mp_max.
        $statsByUser = $rounds->pluck('user')->filter(fn (?User $user): bool => $user?->player !== null)
            ->unique('id')
            ->mapWithKeys(fn (User $user): array => [$user->id => $this->statService->resolve($user->player)]);
        $hpMaxByUser = $statsByUser->map(fn (StatSheet $stats): int => $stats->getHpMax())->all();
        $mpMaxByUser = $statsByUser->map(fn (StatSheet $stats): int => $stats->getMpMax())->all();

        $duration = $this->battleDuration(battle: $battle, rounds: $rounds);

        return response()
            ->view('battle::log', compact('battle', 'rounds', 'participants', 'hpMaxByUser', 'mpMaxByUser', 'duration'))
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Длительность боя: от создания до последнего раунда (для идущего боя — до текущего момента).
     *
     * @param  Collection<int, BattleRound>  $rounds
     */
    private function battleDuration(Battle $battle, Collection $rounds): ?string
    {
        $start = $battle->created_at;
        if ($start === null) {
            return null;
        }

        $end = $battle->status->isActive()
            ? now()
            : ($rounds->max('created_at') ?? $battle->updated_at);
        if ($end === null) {
            return null;
        }

        $seconds = max(0, (int) $start->diffInSeconds($end, absolute: true));
        $minutes = intdiv($seconds, 60);

        return $minutes > 0
            ? __(':min мин :sec сек', ['min' => $minutes, 'sec' => $seconds % 60])
            : __(':sec сек', ['sec' => $seconds]);
    }

    public function leaveClanBoss(int $id): RedirectResponse|JsonResponse
    {
        return $this->actionResponse($this->performLeaveClanBoss($id));
    }

    private function performLeaveClanBoss(int $id): RedirectResponse
    {
        try {
            $structureId = $this->leaveClanBossBattle->execute(Auth::user(), $id);
        } catch (\RuntimeException $exception) {
            return redirect()->route('fight.clan-boss', ['id' => $id])->with('message', $exception->getMessage());
        }
        $this->notifyBattle($id, (int) Auth::id());

        return redirect()->route('clan_boss', ['id' => $structureId])
            ->with('success', __('Вы вышли из боя. Оставшиеся удары сохранены; клановый поход продолжается.'));
    }

    public function runAway($id): View|RedirectResponse|JsonResponse
    {
        return $this->actionResponse($this->performRunAway($id));
    }

    private function performRunAway($id): View|RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        if ($detentionMessage = $this->detention->blockLeaving($user)) {
            return redirect()->route('fight', ['id' => $id])->with('message', $detentionMessage);
        }

        if (! Cache::add('cd:fight:'.$user->id, 1, 1)) {
            return redirect()->route('fight', ['id' => $id]);
        }
        try {
            $runAway = $this->runAway;
            $fightDTO = $runAway->execute($user, (int) $id);
        } catch (HttpException $exception) {
            return redirect()->route('fight', ['id' => $id])->with('message', $exception->getMessage());
        }
        $this->notifyBattle((int) $id, (int) $user->id);
        if ($fightDTO !== null) {
            $battle = $fightDTO->getBattle();
            $round = $fightDTO->getBattleRound();
            $player = $fightDTO->getPlayer();
            $playerDecorator = $this->statService->resolve($player);
            $player->loadMissing(['user' => static fn ($query) => $query->without('player')]);

            if ($fightDTO->isPlayerDead()) {
                return $this->renderBattle('death', $this->pageData->battle($battle, $player, $playerDecorator, round: $round, result: $fightDTO));
            }

            $battle->loadMissing(['detailsWithMonsters.locationMonster.monster', 'detailsWithUsers.user']);
            $randomAttackedMonster = $battle->detailsWithMonsters->first(
                fn (BattleDetail $detail) => $detail->status->isLife() && $detail->locationMonster?->hp_now > 0,
            );

            return $this->renderBattle('attack', $this->pageData->battle(
                $battle, $player, $playerDecorator, $randomAttackedMonster, $round, $fightDTO,
            ));
        }

        $trainingEnded = BattleDetail::where('battle_id', (int) $id)
            ->whereHas('locationMonster.monster', fn ($query) => $query->where('is_training_dummy', true))
            ->exists();

        $escapeMessage = $runAway->escapeMessage ?? 'Вы отступили...';

        return $this->renderBattle('run_away', $this->pageData->escaped($trainingEnded, $escapeMessage));
    }

    private function hitsLeftForClanBoss(?BattleDetail $randomAttackedMonster, User $user): ?int
    {
        return $this->clanBossService->hitsLeftForBattleDetail($randomAttackedMonster, $user);
    }

    private function renderClanBossBattle(
        Battle $battle,
        User $user,
        Structure $lair,
        ?BattleRound $round = null,
        ?FightDTO $fightDTO = null,
    ): View|JsonResponse {
        $player = $user->player;
        $playerDecorator = $this->statService->resolve($player);
        $player->loadMissing(['user' => static fn ($query) => $query->without('player')]);
        $round?->loadMissing('locationMonster.monster');

        $battle->loadMissing(['detailsWithMonsters.locationMonster.monster', 'detailsWithUsers.user']);

        $randomAttackedMonster = BattleDetail::query()
            ->with(['locationMonster.monster'])
            ->whereNotNull('location_monster_id')
            ->where('battle_id', $battle->id)
            ->where('status', 1)
            ->inRandomOrder()
            ->first();

        $lastRound = $round ?? ($battle->status->isFinish()
            ? BattleRound::query()
                ->with(['locationMonster.monster'])
                ->where('battle_id', $battle->id)
                ->orderByDesc('id')
                ->first()
            : null);
        $lastRound?->loadMissing('locationMonster.monster');
        $hitsLeft = $this->hitsLeftForClanBoss($randomAttackedMonster, $user);

        return $this->renderBattle('clan_boss', $this->pageData->battle(
            $battle, $player, $playerDecorator, $randomAttackedMonster, $lastRound, $fightDTO, $lair, $hitsLeft,
        ));
    }

    /**
     * Сообщить остальным участникам боя, что состояние изменилось (через Reverb).
     * Большинство боёв одиночные — тогда слать некому, сигнал не отправляем.
     */
    private function notifyBattle(int $battleId, int $userId): void
    {
        $hasOtherPlayers = BattleDetail::query()
            ->where('battle_id', $battleId)
            ->whereNotNull('user_id')
            ->where('user_id', '!=', $userId)
            ->exists();
        if (! $hasOtherPlayers) {
            return;
        }

        try {
            BattleUpdated::dispatch($battleId, $userId);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    private function renderBattle(string $view, array $page): View|JsonResponse
    {
        if (request()->expectsJson()) {
            return response()->json(['battle' => $page])->header('Cache-Control', 'no-store');
        }

        return view('battle::'.$view, ['page' => $page]);
    }

    private function actionResponse(View|RedirectResponse|JsonResponse $response): View|RedirectResponse|JsonResponse
    {
        if ($response instanceof RedirectResponse && request()->expectsJson()) {
            // Preserve redirect destinations and their session flash messages for the iframe.
            return response()->json(['redirect' => $response->getTargetUrl()])->header('Cache-Control', 'no-store');
        }

        return $response;
    }

    private function clanBossDetailForBattle(Battle $battle): ?BattleDetail
    {
        return BattleDetail::query()
            ->with(['locationMonster.clanBossStageState.run.dungeon'])
            ->where('battle_id', $battle->id)
            ->whereNotNull('location_monster_id')
            ->whereHas('locationMonster', static fn ($query) => $query->whereNotNull('clan_boss_stage_state_id'))
            ->first();
    }

    /** @return array{detail: BattleDetail, lair: Structure}|null */
    private function clanBossAttackContext(int $battleId, int $monsterId): ?array
    {
        $detail = BattleDetail::query()
            ->with('locationMonster.clanBossStageState.run')
            ->where('battle_id', $battleId)
            ->where('location_monster_id', $monsterId)
            ->first();

        $dungeonId = $detail?->locationMonster?->clanBossStageState?->run?->dungeon_id;
        if ($dungeonId === null) {
            return null;
        }

        $lair = Structure::query()
            ->where('type', Structure::TYPE_CLAN_BOSS)
            ->where('dungeon_id', $dungeonId)
            ->first();

        return $lair === null ? null : ['detail' => $detail, 'lair' => $lair];
    }
}
