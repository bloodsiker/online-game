<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Domain\Events\QuestItemDropped;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Прогресс клановых квестов (kill / collect) за убийство монстра: засчитывает цели и выдаёт квестовые предметы. */
final class ClanQuestKillProgress
{
    public function __construct(private readonly BackpackService $backpackService) {}

    public function progress(
        User $user,
        MonsterOnLocation $locationMonster,
        ?int $locationMapId,
        array $objectiveTypes,
    ): array {
        $clanMembership = $user->clanMembership;
        if (! $clanMembership) {
            return [];
        }

        $clanProgress = QuestClanProgress::query()
            ->setEagerLoads([])
            ->where('clan_id', $clanMembership->clan_id)
            ->where('user_id', $user->id)
            ->where('status', QuestPlayerStatus::IN_PROGRESS)
            ->first();

        if (! $clanProgress) {
            return [];
        }

        $messages = [];
        $objectivesMap = QuestDefinitionsCache::objectivesByQuest();
        $clanObjectives = QuestClanObjective::query()
            ->where('quest_clan_progress_id', $clanProgress->id)
            ->get();

        foreach ($clanObjectives as $clanObj) {
            /** @var QuestObjective|null $qo */
            $qo = $objectivesMap[$clanProgress->quest_id][$clanObj->quest_objective_id] ?? null;

            if (! in_array($qo?->type, $objectiveTypes, true)) {
                continue;
            }

            if ($clanProgress->current_stage_id !== null && $qo->stage_id !== $clanProgress->current_stage_id) {
                continue;
            }

            if (! $qo->matchesMonster((int) $locationMonster->monster_id)) {
                continue;
            }

            if ($qo->map_id && (int) $qo->map_id !== (int) $locationMapId) {
                continue;
            }

            if ($clanObj->amount >= $qo->required_amount) {
                continue;
            }

            if ($qo->type === 'collect' && $qo->drop_chance !== null) {
                $roll = mt_rand(0, 10000) / 100;
                if ($roll > $qo->drop_chance) {
                    continue;
                }
            }

            // Условный инкремент против гонки параллельных киллов (см. выше).
            $updated = (bool) $clanObj->newQuery()
                ->whereKey($clanObj->getKey())
                ->where('amount', '<', $qo->required_amount)
                ->increment('amount');

            if (! $updated) {
                continue;
            }

            $clanObj->amount++;

            if ($qo->type === 'collect' && $qo->share_item_id) {
                $shareItem = $qo->collectItem;
                if ($shareItem) {
                    $this->backpackService->addItemByShareItem($user, $shareItem, 1);
                    QuestItemDropped::dispatch($user, (int) $shareItem->id);
                }
            }

            $remaining = $qo->required_amount - $clanObj->amount;

            if ($qo->type === 'collect') {
                $itemName = $qo->collectItem?->name ?? $qo->description ?? 'предмет';
                $msg = $remaining > 0
                    ? sprintf("<p style='margin:2px 0;'><span style='background:#fff3cd; border-left:3px solid #c8990a; padding:2px 6px; display:inline-block;'>[Клан] <b style='color:#5a3e00;'>%s</b> получен! Осталось: <b>%s</b></span></p>", $itemName, $remaining)
                    : sprintf("<p style='margin:2px 0;'><span style='background:#fff3cd; border-left:3px solid #c8990a; padding:2px 6px; display:inline-block;'>✅ [Клан] <b style='color:#5a3e00;'>%s</b> — все собраны!</span></p>", $itemName);
            } else {
                $monsterName = $locationMonster->monster->name;
                $msg = $remaining > 0
                    ? sprintf("<p style='margin:2px 0;'><span style='background:#fff3cd; border-left:3px solid #c8990a; padding:2px 6px; display:inline-block;'>[Клан] ⚔️ <b style='color:#5a3e00;'>%s</b> уничтожен! Осталось: <b>%s</b></span></p>", $monsterName, $remaining)
                    : sprintf("<p style='margin:2px 0;'><span style='background:#fff3cd; border-left:3px solid #c8990a; padding:2px 6px; display:inline-block;'>✅ 🏰 [Клан] <b style='color:#5a3e00;'>%s</b> — все уничтожены!</span></p>", $monsterName);
            }

            $messages[] = $msg;
        }

        return $messages;
    }
}
