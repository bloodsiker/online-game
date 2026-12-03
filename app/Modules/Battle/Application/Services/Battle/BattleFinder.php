<?php

namespace App\Modules\Battle\Application\Services\Battle;

use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Infrastructure\Persistence\BattleRepository;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;

readonly class BattleFinder
{
    public function __construct(
        private BattleRepository $battleRepository,
    ) {}

    public function findActiveForPlayer(Location $location, ?int $dungeonRunId = null): ?Battle
    {
        $user = auth()->user();
        $battle = $this->battleRepository->findActiveBattleOnLocation($location, $dungeonRunId, excludeClanBoss: true);

        if (! $battle) {
            return null;
        }

        $detail = BattleDetail::where(['user_id' => $user->id, 'battle_id' => $battle->id])->first();

        if (! $detail) {
            $this->battleRepository->createBattleDetails($battle, $user);
            $this->addJoinMessage($battle, $user);
        } elseif ($detail->status->isDeath()) {
            $detail->status = BattleDetailStatus::LIFE;
            $detail->save();
            $this->addJoinMessage($battle, $user, true);
        }

        return $battle;
    }

    private function addJoinMessage(Battle $battle, $user, bool $returned = false): void
    {
        $action = $returned
            ? '<p><b>Игрок вернулся в бой после возрождения.</b></p>'
            : "<p><span class='text-red'><b>ВНИМАНИЕ!</b></span> <b>Вы атакованы!</b></p>";
        $this->battleRepository->createBattleRound($battle, $action, $user);
    }
}
