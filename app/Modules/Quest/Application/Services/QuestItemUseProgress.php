<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\Services;

use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Npc\Infrastructure\Persistence\Models\Npc;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestPlayerObjective;
use Illuminate\Support\Collection;

/** Прогресс целей «использовать предмет» (в локации, у NPC, на монстре) — личных и клановых квестов. */
final class QuestItemUseProgress
{
    public function __construct(private readonly QuestPersonalProgress $personalProgress = new QuestPersonalProgress) {}

    /**
     * Засчитывает успешное использование предмета в активных целях use_item.
     * Контекст цели вычисляется на сервере по текущей локации игрока, поэтому
     * клиент не может подменить NPC, монстра, карту или локацию.
     *
     * @return array{matched: bool, consume: bool, messages: list<string>}
     */
    public function progress(Player $player, int $shareItemId): array
    {
        return $this->progressPrepared($this->prepare($player, $shareItemId));
    }

    /**
     * Один раз на запрос находит все подходящие незавершённые цели. Подготовленный
     * список можно сначала использовать для проверки доступности предмета, а затем
     * передать в progressPrepared() без повторного обхода и запросов.
     *
     * @return list<array{progress: QuestPlayerObjective|QuestClanObjective, objective: QuestObjective}>
     */
    public function prepare(Player $player, int $shareItemId): array
    {
        $matches = [];
        $definitions = QuestDefinitionsCache::objectivesByQuest();
        $targetTypes = $this->itemUseTargetTypes($definitions, $shareItemId);
        if ($targetTypes === []) {
            return $matches;
        }

        [$questPlayers, $progressByQuestPlayer, $objectivesMap] = $this->personalProgress->load($player);
        $context = $this->itemUseContext($player, $targetTypes);

        foreach ($questPlayers as $questPlayer) {
            foreach ($progressByQuestPlayer[$questPlayer->id] ?? [] as $progress) {
                $objective = $objectivesMap[$questPlayer->quest_id][$progress->quest_objective_id] ?? null;
                if ($this->isPendingItemUseMatch($progress, $objective, $questPlayer->current_stage_id, $shareItemId, $context)) {
                    $matches[] = compact('progress', 'objective');
                }
            }
        }

        $membership = $player->user->clanMembership;
        if (! $membership) {
            return $matches;
        }

        $clanProgress = QuestClanProgress::query()
            ->setEagerLoads([])
            ->where('clan_id', $membership->clan_id)
            ->where('user_id', $player->user_id)
            ->where('status', QuestPlayerStatus::IN_PROGRESS)
            ->first();

        if (! $clanProgress) {
            return $matches;
        }

        foreach (QuestClanObjective::query()->where('quest_clan_progress_id', $clanProgress->id)->get() as $progress) {
            $objective = $objectivesMap[$clanProgress->quest_id][$progress->quest_objective_id] ?? null;
            if ($this->isPendingItemUseMatch($progress, $objective, $clanProgress->current_stage_id, $shareItemId, $context)) {
                $matches[] = compact('progress', 'objective');
            }
        }

        return $matches;
    }

    /**
     * @param  list<array{progress: QuestPlayerObjective|QuestClanObjective, objective: QuestObjective}>  $matches
     * @return array{matched: bool, consume: bool, messages: list<string>}
     */
    public function progressPrepared(array $matches): array
    {
        $result = ['matched' => false, 'consume' => false, 'messages' => []];

        foreach ($matches as $match) {
            $this->incrementItemUseObjective($match['progress'], $match['objective'], $result);
        }

        return $result;
    }

    /**
     * @param  list<string>  $targetTypes
     * @return array{location_id: int, map_id: ?int, npc_ids: list<int>, monster_ids: list<int>}
     */
    private function itemUseContext(Player $player, array $targetTypes): array
    {
        $locationId = (int) $player->user->location_id;

        return [
            'location_id' => $locationId,
            'map_id' => Location::query()->whereKey($locationId)->value('map_id'),
            'npc_ids' => in_array('npc', $targetTypes, true)
                ? Npc::query()->where('location_id', $locationId)->where('is_active', true)
                    ->pluck('id')->map(fn ($id) => (int) $id)->all()
                : [],
            'monster_ids' => in_array('monster', $targetTypes, true)
                ? MonsterOnLocation::query()->where('location_id', $locationId)->where('active', true)
                    ->pluck('monster_id')->map(fn ($id) => (int) $id)->unique()->values()->all()
                : [],
        ];
    }

    /**
     * @param  array<int, Collection<int, QuestObjective>>  $objectivesMap
     * @return list<string>
     */
    private function itemUseTargetTypes(array $objectivesMap, int $shareItemId): array
    {
        return collect($objectivesMap)
            ->flatten(1)
            ->filter(fn (QuestObjective $objective) => $objective->type === 'use_item'
                && (int) $objective->share_item_id === $shareItemId)
            ->pluck('target_type')
            ->unique()
            ->values()
            ->all();
    }

    /** @param array{location_id: int, map_id: ?int, npc_ids: list<int>, monster_ids: list<int>} $context */
    private function matchesItemUse(
        ?QuestObjective $objective,
        ?int $currentStageId,
        int $shareItemId,
        array $context,
    ): bool {
        if ($objective?->type !== 'use_item' || (int) $objective->share_item_id !== $shareItemId) {
            return false;
        }

        if ($currentStageId !== null && (int) $objective->stage_id !== $currentStageId) {
            return false;
        }

        if ($objective->map_id && (int) $objective->map_id !== (int) $context['map_id']) {
            return false;
        }

        return match ($objective->target_type) {
            'location' => (int) $objective->target_id === $context['location_id'],
            'npc' => in_array((int) $objective->target_id, $context['npc_ids'], true),
            'monster' => in_array((int) $objective->target_id, $context['monster_ids'], true),
            'item' => ! $objective->target_id || (int) $objective->target_id === $shareItemId,
            default => false,
        };
    }

    /**
     * @param  QuestPlayerObjective|QuestClanObjective  $progress
     * @param  array{location_id: int, map_id: ?int, npc_ids: list<int>, monster_ids: list<int>}  $context
     */
    private function isPendingItemUseMatch(
        $progress,
        ?QuestObjective $objective,
        ?int $currentStageId,
        int $shareItemId,
        array $context,
    ): bool {
        return $this->matchesItemUse($objective, $currentStageId, $shareItemId, $context)
            && (int) $progress->amount < max(1, (int) $objective->required_amount);
    }

    /**
     * @param  QuestPlayerObjective|QuestClanObjective  $progress
     * @param  array{matched: bool, consume: bool, messages: list<string>}  $result
     */
    private function incrementItemUseObjective($progress, QuestObjective $objective, array &$result): void
    {
        $required = max(1, (int) $objective->required_amount);
        if ((int) $progress->amount >= $required) {
            return;
        }

        $updated = (bool) $progress->newQuery()
            ->whereKey($progress->getKey())
            ->where('amount', '<', $required)
            ->increment('amount');

        if (! $updated) {
            return;
        }

        $progress->amount++;
        $result['matched'] = true;
        $result['consume'] = $result['consume'] || (bool) $objective->consume_item;
        $result['messages'][] = $objective->description ?: 'Квестовый предмет использован.';
    }
}
