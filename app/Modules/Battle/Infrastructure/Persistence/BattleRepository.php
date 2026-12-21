<?php

declare(strict_types=1);

namespace App\Modules\Battle\Infrastructure\Persistence;

use App\Modules\Battle\Application\UseCases\GetHomepageBossBattles;
use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Domain\Enums\BattleStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleRound;
use App\Modules\Location\Infrastructure\Persistence\Models\GatheringAttempt;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BattleRepository
{
    public function getQuery(): Builder
    {
        return Battle::query()->select(['battles.*']);
    }

    /**
     * Бой клановых боссов изолирован по походу: общий (обычный) поиск боя на локации их не видит ($excludeClanBoss),
     * а общий бой ищется по конкретному экземпляру босса ($clanBossInstanceId). Иначе игроки чужого клана
     * и обычные нападающие втягиваются в чужой бой на общей локации логова.
     */
    public function findActiveBattleOnLocation(Location $location, ?int $dungeonRunId = null, ?int $monsterSessionId = null, bool $forUpdate = false, bool $excludeClanBoss = false, ?int $clanBossInstanceId = null, ?int $viewerUserId = null): ?Battle
    {
        return $this->getQuery()
            ->where(['location_id' => $location->id, 'status' => BattleStatus::ACTIVE])
            ->when(
                $dungeonRunId !== null,
                fn (Builder $query) => $query->where('dungeon_run_id', $dungeonRunId),
                fn (Builder $query) => $query->whereNull('dungeon_run_id'),
            )
            ->when($monsterSessionId !== null && $dungeonRunId === null,
                fn ($query) => $query->whereHas('details', fn ($detail) => $detail->whereHas('locationMonster', fn ($spawn) => $spawn->where('dungeon_session_id', $monsterSessionId))))
            ->when($clanBossInstanceId !== null, fn (Builder $query) => $query->whereHas(
                'details', fn ($detail) => $detail->where('location_monster_id', $clanBossInstanceId),
            ))
            ->when($clanBossInstanceId === null && $excludeClanBoss, fn (Builder $query) => $query->whereDoesntHave('details', fn ($detail) => $detail->whereHas(
                'locationMonster',
                fn ($spawn) => $spawn->whereNotNull('clan_boss_stage_state_id'),
            )))
            // Тренировка на чучеле — личный бой: чужие такие бои не считаются «боем на локации».
            ->when($viewerUserId !== null, fn (Builder $query) => $query->where(fn (Builder $visible) => $visible
                ->whereDoesntHave('details', fn ($detail) => $detail->whereHas('locationMonster.monster', fn ($monster) => $monster->where('is_training_dummy', true)))
                ->orWhereHas('details', fn ($detail) => $detail->where('user_id', $viewerUserId))))
            ->when($forUpdate, fn ($query) => $query->lockForUpdate())
            ->orderBy('id')->first();
    }

    /** Активный бой на локации, в котором игрок сейчас сражается (кроме боёв с клановым боссом). */
    public function findLivingBattleForUser(Location $location, int $userId, bool $forUpdate = false): ?Battle
    {
        return $this->getQuery()
            ->where(['location_id' => $location->id, 'status' => BattleStatus::ACTIVE])
            ->whereHas('details', fn ($detail) => $detail->where('user_id', $userId)->where('status', BattleDetailStatus::LIFE))
            ->whereDoesntHave('details', fn ($detail) => $detail->whereHas(
                'locationMonster',
                fn ($spawn) => $spawn->whereNotNull('clan_boss_stage_state_id'),
            ))
            ->when($forUpdate, fn ($query) => $query->lockForUpdate())
            ->orderBy('id')->first();
    }

    public function hasLivingPlayerInActiveBattle(int $userId, int $locationId): bool
    {
        // Начинаем с активных боёв локации (индекс status+location_id, единицы строк), а не с участий игрока:
        // у старых игроков десятки тысяч завершённых боёв, и запрос от battle_details перебирал их все.
        return Battle::query()
            ->where('status', BattleStatus::ACTIVE)
            ->where('location_id', $locationId)
            ->whereHas('details', static fn ($detail) => $detail
                ->where('user_id', $userId)
                ->where('status', BattleDetailStatus::LIFE))
            // Бой с клановым боссом не удерживает игрока на локации (выход — «Безопасный выход» или просто уход).
            ->whereDoesntHave('details', static fn ($detail) => $detail->whereHas(
                'locationMonster',
                static fn ($spawn) => $spawn->whereNotNull('clan_boss_stage_state_id'),
            ))
            ->exists();
    }

    public function finishBattle(int $id): Battle
    {
        /** @var Battle $battle */
        $battle = Battle::query()->findOrFail($id);
        $battle->update(['status' => BattleStatus::FINISH]);

        return $battle;
    }

    public function createBattle(Location $location, ?int $dungeonRunId = null): Battle
    {
        $attributes = [
            'location_id' => $location->id,
            'status' => BattleStatus::ACTIVE,
            'rounds' => 0,
        ];
        if ($dungeonRunId !== null) {
            $attributes['dungeon_run_id'] = $dungeonRunId;
        }

        return Battle::query()->create($attributes);
    }

    public function createBattleDetails(Battle $battle, ?User $user = null, ?MonsterOnLocation $monsterOnLocation = null): BattleDetail
    {
        $identity = ['battle_id' => $battle->id];

        if ($user instanceof User) {
            GatheringAttempt::query()->where('player_id', $user->player->id)->delete();
            $identity['user_id'] = $user->id;
        }

        if ($monsterOnLocation instanceof MonsterOnLocation) {
            $identity['location_monster_id'] = $monsterOnLocation->id;

            // Новый бой с боссом должен сразу появиться в списке на главной странице.
            if ($monsterOnLocation->monster?->is_boss) {
                GetHomepageBossBattles::forget();
            }
        }

        // firstOrCreate uses a savepoint and handles only a real unique conflict.
        return BattleDetail::query()->lockForUpdate()->firstOrCreate(attributes: $identity);
    }

    public function recordNotice(Battle $battle, string $action, User $user): BattleRound
    {
        return DB::transaction(function () use ($battle, $user, $action): BattleRound {
            Battle::whereKey($battle->id)->lockForUpdate()->firstOrFail();

            // Отрицательные номера сохраняют уникальность записей журнала и не расходуют боевые раунды.
            $lastNoticeNumber = BattleRound::query()->where('battle_id', $battle->id)
                ->where('round_number', '<', 0)
                ->orderBy('round_number')->lockForUpdate()->value('round_number');

            return BattleRound::create([
                'battle_id' => $battle->id,
                'round_number' => ($lastNoticeNumber ?? 0) - 1,
                'user_id' => $user->id,
                'action' => $action,
            ]);
        });
    }
}
