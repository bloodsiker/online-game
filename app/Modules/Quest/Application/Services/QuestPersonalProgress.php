<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\Services;

use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestPlayer;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestPlayerObjective;
use Illuminate\Support\Collection;

final class QuestPersonalProgress
{
    /**
     * Активные персональные квесты игрока + строки прогресса одним запросом.
     * Определения целей берутся из версионного кэша — SQL по статичной
     * таблице quest_objectives не выполняется.
     *
     * @return array{0: Collection<int, QuestPlayer>, 1: array<int, list<QuestPlayerObjective>>, 2: array<int, Collection<int, QuestObjective>>}
     */
    public function load(Player $player): array
    {
        $questPlayers = $player->questsInProgress()->setEagerLoads([])->get();
        if ($questPlayers->isEmpty()) {
            return [$questPlayers, [], []];
        }

        $objectivesMap = QuestDefinitionsCache::objectivesByQuest();

        $progressByQuestPlayer = QuestPlayerObjective::query()
            ->whereIn('quest_player_id', $questPlayers->modelKeys())
            ->get()
            ->groupBy('quest_player_id')
            ->all();

        return [$questPlayers, $progressByQuestPlayer, $objectivesMap];
    }
}
