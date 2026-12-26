<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\Services;

use App\Modules\Item\Application\ItemEffect\Strategies\RespecStatsStrategy;
use App\Modules\Player\Domain\Events\PlayerChangeStat;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Race\Infrastructure\Persistence\Models\Race;

/** Смена расы по сертификату: вложенные игроком очки возвращаются, статы стартуют с базы новой расы. */
final class PlayerRaceChange
{
    /** @return int Сколько свободных очков возвращено */
    public function apply(Player $player, Race $newRace): int
    {
        // Та же формула, что и RespecStatsStrategy: старый расовый прирост
        // вычитается из текущих статов, остаток (вложенное игроком) уходит
        // в свободные очки, после чего статы стартуют с базы новой расы.
        $oldRace = $player->race;
        $levelsGained = max(0, $player->lvl - 1);
        $refund = 0;

        foreach (RespecStatsStrategy::STATS as $stat) {
            $oldRaceGrowth = (float) ($oldRace?->{$stat} ?? 0) * $levelsGained;
            $oldBaseline = RespecStatsStrategy::STARTING_VALUE + $oldRaceGrowth;
            $allocated = max(0.0, (float) $player->{$stat} - $oldBaseline);
            $refund += (int) round($allocated);

            $newRaceGrowth = (float) $newRace->{$stat} * $levelsGained;
            $player->{$stat} = RespecStatsStrategy::STARTING_VALUE + $newRaceGrowth;
        }

        $player->race_id = $newRace->id;
        $player->free_stats += $refund;
        $player->save();

        event(new PlayerChangeStat($player, restoreResources: false));

        return $refund;
    }
}
