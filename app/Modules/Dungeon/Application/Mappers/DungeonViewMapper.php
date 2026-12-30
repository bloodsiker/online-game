<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\Mappers;

use App\Modules\Dungeon\Application\DTOs\ActiveDungeonSessionDTO;
use App\Modules\Dungeon\Application\DTOs\DungeonEndlessRulesDTO;
use App\Modules\Dungeon\Application\DTOs\DungeonFloorRewardDTO;
use App\Modules\Dungeon\Application\DTOs\DungeonIndexPageDTO;
use App\Modules\Dungeon\Application\DTOs\DungeonLeaderboardDTO;
use App\Modules\Dungeon\Application\DTOs\DungeonShowPageDTO;
use App\Modules\Dungeon\Application\DTOs\DungeonViewDTO;
use App\Modules\Dungeon\Domain\Enums\DungeonDeathBehavior;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonCheckpointReward;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use Illuminate\Support\Collection;

class DungeonViewMapper
{
    /**
     * @param  Collection<int, Dungeon>  $dungeons
     * @param  array<int, int>  $personalCooldownSeconds
     */
    public function mapIndex(Collection $dungeons, ?DungeonSession $activeSession, array $personalCooldownSeconds = []): DungeonIndexPageDTO
    {
        return new DungeonIndexPageDTO(
            dungeons: $dungeons->map(fn (Dungeon $dungeon): DungeonViewDTO => $this->mapDungeon($dungeon))->all(),
            activeSession: $this->mapActiveSession($activeSession),
            personalCooldownSeconds: $personalCooldownSeconds,
        );
    }

    public function mapShow(Dungeon $dungeon, ?DungeonSession $activeSession, ?DungeonLeaderboardDTO $leaderboard = null): DungeonShowPageDTO
    {
        return new DungeonShowPageDTO(
            dungeon: $this->mapDungeon($dungeon),
            activeSession: $this->mapActiveSession($activeSession),
            leaderboard: $leaderboard,
            endlessRules: $this->mapEndlessRules($dungeon),
        );
    }

    private function mapEndlessRules(Dungeon $dungeon): ?DungeonEndlessRulesDTO
    {
        if (! $dungeon->isEndless()) {
            return null;
        }

        $rewards = $dungeon->checkpointRewards()->with('shareItem')->orderBy('wave_from')->get()
            ->filter(fn (DungeonCheckpointReward $reward): bool => $reward->shareItem !== null);
        $map = fn (DungeonCheckpointReward $reward): DungeonFloorRewardDTO => new DungeonFloorRewardDTO(
            floors: $this->floorsLabel($reward),
            itemName: (string) $reward->shareItem->name,
            itemColor: $reward->shareItem->rarity?->color() ?? '',
            amount: max(1, (int) $reward->amount),
            chance: (float) $reward->drop_chance,
        );

        return new DungeonEndlessRulesDTO(
            checkpointEvery: (int) $dungeon->checkpoint_every,
            bossEvery: (int) $dungeon->boss_every,
            powerPerWavePercent: (int) round((float) $dungeon->power_per_wave * 100),
            weeklyRewardMinWave: (int) $dungeon->weekly_reward_min_wave,
            checkpointRewards: $rewards->filter(fn (DungeonCheckpointReward $reward): bool => $reward->every_waves > 1)->map($map)->values()->all(),
            floorDrops: $rewards->filter(fn (DungeonCheckpointReward $reward): bool => $reward->every_waves === 1)->map($map)->values()->all(),
        );
    }

    private function floorsLabel(DungeonCheckpointReward $reward): string
    {
        $every = (int) $reward->every_waves;
        $from = (int) $reward->wave_from;
        if ($every === 1) {
            return __('любой этаж');
        }

        $range = $reward->wave_to !== null ? $from.'–'.$reward->wave_to : $from.'+';

        return __('каждый :n-й этаж', ['n' => $every]).' ('.$range.')';
    }

    public function mapActiveSession(?DungeonSession $session): ?ActiveDungeonSessionDTO
    {
        if ($session === null) {
            return null;
        }

        return new ActiveDungeonSessionDTO(
            dungeonId: $session->dungeon_id,
            dungeonName: (string) $session->dungeon->name,
            expiresAtTimestamp: $session->expires_at?->timestamp,
            canReenter: $session->dungeon->death_behavior === DungeonDeathBehavior::KICK_CAN_REENTER
                || (int) $session->user?->currentLocation?->dungeon_id !== (int) $session->dungeon_id,
        );
    }

    private function mapDungeon(Dungeon $dungeon): DungeonViewDTO
    {
        return new DungeonViewDTO(
            id: $dungeon->id,
            name: (string) $dungeon->name,
            description: $dungeon->description,
            tier: (int) $dungeon->tier,
            maxPlayers: (int) $dungeon->max_players,
            minLevel: (int) $dungeon->min_level,
            cooldownSeconds: (int) $dungeon->cooldown_seconds,
            cooldownType: $dungeon->cooldown_type?->value,
            timeLimitSeconds: $dungeon->time_limit_seconds,
            requiresKey: $dungeon->requiresKey(),
            entryKeyName: $dungeon->entryItem?->name,
            entryLocationId: $dungeon->entry_location_id,
            deathBehavior: $dungeon->death_behavior->value,
            deathBehaviorLabel: $dungeon->death_behavior->label(),
            deathReturnLocationId: $dungeon->death_return_location_id,
            monsterRespawn: (bool) $dungeon->monster_respawn,
            entryReady: $dungeon->isEntryReady(),
            isClanBoss: $dungeon->isClanBoss(),
        );
    }
}
