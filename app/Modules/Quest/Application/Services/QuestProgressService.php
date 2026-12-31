<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Effect\Application\Services\EffectBonusService;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;
use App\Modules\Quest\Domain\DTOs\QuestItemGateState;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Domain\Events\QuestItemDropped;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestPlayerObjective;
use App\Modules\User\Infrastructure\Persistence\Models\User;

class QuestProgressService
{
    private readonly QuestItemUseProgress $itemUse;

    private readonly ClanQuestKillProgress $clanKills;

    public function __construct(
        private readonly BackpackService $backpackService,
        private readonly EffectBonusService $effectBonus = new EffectBonusService,
        private readonly QuestPersonalProgress $personalProgress = new QuestPersonalProgress,
        ?QuestItemUseProgress $itemUseProgress = null,
        ?ClanQuestKillProgress $clanKillProgress = null,
    ) {
        $this->itemUse = $itemUseProgress ?? new QuestItemUseProgress($personalProgress);
        $this->clanKills = $clanKillProgress ?? new ClanQuestKillProgress($backpackService);
    }

    public function resolveItemGate(User $user, Quest $quest): QuestItemGateState
    {
        $objectives = $quest->objectives
            ->where('type', 'collect')
            ->where('target_type', 'item')
            ->filter(fn (QuestObjective $objective) => (bool) $objective->share_item_id);

        if ($objectives->isEmpty()) {
            return new QuestItemGateState(
                backpackCounts: [],
                missingItemNames: [],
            );
        }

        $objectives->loadMissing('collectItem');
        $counts = $this->backpackService->countByShareItemIds(
            $user,
            $objectives->pluck('share_item_id')->map(fn ($id) => (int) $id)->unique()->values()->all(),
        );

        $missing = $objectives
            ->filter(fn (QuestObjective $objective) => ($counts[(int) $objective->share_item_id] ?? 0) < (int) $objective->required_amount)
            ->map(fn (QuestObjective $objective) => $objective->collectItem?->name ?? 'предмет')
            ->values()
            ->all();

        return new QuestItemGateState(
            backpackCounts: $counts,
            missingItemNames: $missing,
        );
    }

    /**
     * Цели «принести предмет» (collect + target_type=item) засчитываются по тому, что сейчас лежит
     * в рюкзаке: квест можно взять с пустыми руками, а прогресс подтягивается при каждом визите
     * к НПС / в журнал и перед сдачей. Сами предметы забираются при сдаче (QuestInventoryService).
     */
    public function syncBackpackItemObjectives(Player $player): void
    {
        [$questPlayers, $progressByQuestPlayer, $objectivesMap] = $this->personalProgress->load($player);
        $tracked = [];
        foreach ($questPlayers as $questPlayer) {
            foreach ($progressByQuestPlayer[$questPlayer->id] ?? [] as $playerObj) {
                $qo = $objectivesMap[$questPlayer->quest_id][$playerObj->quest_objective_id] ?? null;
                if ($qo?->type === 'collect' && $qo->target_type === 'item' && $qo->share_item_id) {
                    $tracked[] = [$playerObj, $qo];
                }
            }
        }
        if ($tracked === []) {
            return;
        }

        $counts = $this->backpackService->countByShareItemIds(
            $player->user,
            array_values(array_unique(array_map(static fn (array $pair): int => (int) $pair[1]->share_item_id, $tracked))),
        );
        foreach ($tracked as [$playerObj, $qo]) {
            $amount = min((int) $qo->required_amount, $counts[(int) $qo->share_item_id] ?? 0);
            if ((int) $playerObj->amount !== $amount) {
                $playerObj->newQuery()->whereKey($playerObj->getKey())->update(['amount' => $amount]);
            }
        }
    }

    /**
     * @return list<string> One-time messages for the caller to display.
     */
    public function progressKillAndCollect(Player $player, MonsterOnLocation $locationMonster, bool $includeClanKills = true): array
    {
        $messages = [];
        $activeEffectCache = [];

        // Карта локации нужна для целей с фильтром по map_id —
        // грузим связь один раз вместо ленивой загрузки на каждую цель.
        $locationMonster->loadMissing('location');
        $locationMapId = $locationMonster->location?->map_id;

        [$questPlayers, $progressByQuestPlayer, $objectivesMap] = $this->personalProgress->load($player);

        foreach ($questPlayers as $questPlayer) {
            foreach ($progressByQuestPlayer[$questPlayer->id] ?? [] as $playerObj) {
                /** @var QuestObjective|null $qo */
                $qo = $objectivesMap[$questPlayer->quest_id][$playerObj->quest_objective_id] ?? null;

                if (! in_array($qo?->type, ['kill', 'collect'], true)) {
                    continue;
                }

                if ($questPlayer->current_stage_id !== null && $qo->stage_id !== $questPlayer->current_stage_id) {
                    continue;
                }

                if (! $qo->matchesMonster((int) $locationMonster->monster_id)) {
                    continue;
                }

                if ($qo->map_id && (int) $qo->map_id !== (int) $locationMapId) {
                    continue;
                }

                if ($playerObj->amount >= $qo->required_amount) {
                    continue;
                }

                if ($qo->required_active_effect_id !== null
                    && ! $this->hasActiveEffect($player, (int) $qo->required_active_effect_id, $activeEffectCache)) {
                    continue;
                }

                if ($qo->type === 'collect' && $qo->drop_chance !== null) {
                    $chance = (float) $qo->drop_chance;
                    // «Эликсир удачи охотника» не ускоряет предметы, которые падают только под особым эффектом.
                    if ($qo->required_active_effect_id === null) {
                        $chance *= 1 + $this->effectBonus->percent((int) $player->id, EffectBonusService::DROP_CHANCE) / 100;
                    }
                    $roll = mt_rand(0, 10000) / 100;
                    if ($roll > $chance) {
                        continue;
                    }
                }

                // Условный инкремент закрывает гонку параллельных киллов
                // (без него двое могли бы перевалить required_amount).
                $updated = (bool) $playerObj->newQuery()
                    ->whereKey($playerObj->getKey())
                    ->where('amount', '<', $qo->required_amount)
                    ->increment('amount');

                if (! $updated) {
                    continue;
                }

                $playerObj->amount++;

                if ($qo->type === 'collect' && $qo->share_item_id) {
                    $shareItem = $qo->collectItem;
                    if ($shareItem) {
                        $this->backpackService->addItemByShareItem($player->user, $shareItem, 1);
                        QuestItemDropped::dispatch($player->user, (int) $shareItem->id);
                    }
                }

                $remaining = $qo->required_amount - $playerObj->amount;

                if ($qo->type === 'collect') {
                    $itemName = $qo->collectItem?->name ?? $qo->description ?? 'предмет';
                    $msg = $remaining > 0
                        ? sprintf("<p style='margin:2px 0;'><span style='background:#d4edda; border-left:3px solid #28a745; padding:2px 6px; display:inline-block;'> <b style='color:#155724;'>%s</b> получен! Осталось собрать: <b>%s</b> <span style='color:#666;'>(с %s)</span></span></p>", $itemName, $remaining, $locationMonster->monster->name)
                        : sprintf("<p style='margin:2px 0;'><span style='background:#c3e6cb; border-left:3px solid #28a745; padding:2px 6px; display:inline-block;'>✅ <b style='color:#155724;'>%s</b> — все собраны для квеста!</span></p>", $itemName);
                } else {
                    $monsterName = $locationMonster->monster->name;
                    $msg = $remaining > 0
                        ? sprintf("<p style='margin:2px 0;'><span style='background:#fde8e8; border-left:3px solid #c0392b; padding:2px 6px; display:inline-block;'>⚔️ <b style='color:#7b1a1a;'>%s</b> уничтожен! Осталось убить: <b>%s</b></span></p>", $monsterName, $remaining)
                        : sprintf("<p style='margin:2px 0;'><span style='background:#f5c6c6; border-left:3px solid #c0392b; padding:2px 6px; display:inline-block;'>✅ <b style='color:#7b1a1a;'>%s</b> — все уничтожены для квеста!</span></p>", $monsterName);
                }

                $messages[] = $msg;
            }
        }

        $clanObjectiveTypes = $includeClanKills ? ['kill', 'collect'] : ['collect'];

        return [...$messages, ...$this->clanKills->progress($player->user, $locationMonster, $locationMapId, $clanObjectiveTypes)];
    }

    /** @return list<string> */
    public function progressClanBossKill(User $user, MonsterOnLocation $locationMonster): array
    {
        $locationMonster->loadMissing('location');

        return $this->clanKills->progress($user, $locationMonster, $locationMonster->location?->map_id, ['kill']);
    }

    /**
     * Прогрессирует цели type=talk при посещении страницы НПС — у kill/collect триггер
     * бой, у talk триггера не было вообще: amount никогда не рос, required_amount(1)
     * был недостижим, квест с такой целью нельзя было завершить ни при каких условиях
     * (см. QuestPlayer::isAllObjectivesComplete/isCurrentStageComplete — 'talk' не входит
     * в список типов, освобождённых от проверки amount, в отличие от 'deliver').
     *
     * @return list<string> Одноразовые сообщения для отображения на странице НПС.
     */
    public function progressTalk(Player $player, int $npcId): array
    {
        $messages = [];

        [$questPlayers, $progressByQuestPlayer, $objectivesMap] = $this->personalProgress->load($player);

        foreach ($questPlayers as $questPlayer) {
            foreach ($progressByQuestPlayer[$questPlayer->id] ?? [] as $playerObj) {
                /** @var QuestObjective|null $qo */
                $qo = $objectivesMap[$questPlayer->quest_id][$playerObj->quest_objective_id] ?? null;

                if ($qo?->type !== 'talk' || $qo->target_type !== 'npc') {
                    continue;
                }

                if ($questPlayer->current_stage_id !== null && $qo->stage_id !== $questPlayer->current_stage_id) {
                    continue;
                }

                if (! $qo->matchesMonster($npcId)) {
                    continue;
                }

                if ($playerObj->amount >= $qo->required_amount) {
                    continue;
                }

                // Тот же race-safe условный инкремент, что и у kill/collect.
                $updated = (bool) $playerObj->newQuery()
                    ->whereKey($playerObj->getKey())
                    ->where('amount', '<', $qo->required_amount)
                    ->increment('amount');

                if (! $updated) {
                    continue;
                }

                $playerObj->amount++;

                $remaining = $qo->required_amount - $playerObj->amount;
                $messages[] = $remaining > 0
                    ? sprintf("<p style='margin:2px 0;'><span style='background:#e2e3ff; border-left:3px solid #4b3fae; padding:2px 6px; display:inline-block;'>💬 Разговор состоялся. Осталось поговорить ещё с: <b>%s</b></span></p>", $remaining)
                    : "<p style='margin:2px 0;'><span style='background:#d6d8ff; border-left:3px solid #4b3fae; padding:2px 6px; display:inline-block;'>✅ Все нужные разговоры состоялись!</span></p>";
            }
        }

        return $messages;
    }

    /**
     * Засчитывает успешное использование предмета в активных целях use_item.
     * Контекст цели вычисляется на сервере по текущей локации игрока, поэтому
     * клиент не может подменить NPC, монстра, карту или локацию.
     *
     * @return array{matched: bool, consume: bool, messages: list<string>}
     */
    public function progressItemUse(Player $player, int $shareItemId): array
    {
        return $this->itemUse->progress($player, $shareItemId);
    }

    /**
     * Один раз на запрос находит все подходящие незавершённые цели. Подготовленный
     * список можно сначала использовать для проверки доступности предмета, а затем
     * передать в progressPreparedItemUse() без повторного обхода и запросов.
     *
     * @return list<array{progress: QuestPlayerObjective|QuestClanObjective, objective: QuestObjective}>
     */
    public function prepareItemUse(Player $player, int $shareItemId): array
    {
        return $this->itemUse->prepare($player, $shareItemId);
    }

    /**
     * @param  list<array{progress: QuestPlayerObjective|QuestClanObjective, objective: QuestObjective}>  $matches
     * @return array{matched: bool, consume: bool, messages: list<string>}
     */
    public function progressPreparedItemUse(array $matches): array
    {
        return $this->itemUse->progressPrepared($matches);
    }

    /** @param  array<int, bool>  $cache */
    private function hasActiveEffect(Player $player, int $effectId, array &$cache): bool
    {
        return $cache[$effectId] ??= PlayerActiveEffect::query()
            ->where('player_id', $player->id)
            ->where('effect_id', $effectId)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    /**
     * Откатывает прогресс сбора для 'collect'-заданий при выбросе квестового
     * предмета из рюкзака — иначе прогресс останется засчитан без предмета на руках.
     */
    public function decreaseCollectProgress(Player $player, int $shareItemId, int $qty): void
    {
        if ($qty <= 0) {
            return;
        }

        [$questPlayers, $progressByQuestPlayer, $objectivesMap] = $this->personalProgress->load($player);

        foreach ($questPlayers as $questPlayer) {
            foreach ($progressByQuestPlayer[$questPlayer->id] ?? [] as $playerObj) {
                /** @var QuestObjective|null $qo */
                $qo = $objectivesMap[$questPlayer->quest_id][$playerObj->quest_objective_id] ?? null;

                if (! $qo || $qo->type !== 'collect' || (int) $qo->share_item_id !== $shareItemId) {
                    continue;
                }

                $decrease = min($qty, $playerObj->amount);
                if ($decrease > 0) {
                    $playerObj->decrement('amount', $decrease);
                }
            }
        }

        $clanMembership = $player->user->clanMembership;
        if (! $clanMembership) {
            return;
        }

        $clanProgress = QuestClanProgress::query()
            ->setEagerLoads([])
            ->where('clan_id', $clanMembership->clan_id)
            ->where('user_id', $player->user_id)
            ->where('status', QuestPlayerStatus::IN_PROGRESS)
            ->first();

        if (! $clanProgress) {
            return;
        }

        $clanObjectives = QuestClanObjective::query()
            ->where('quest_clan_progress_id', $clanProgress->id)
            ->get();

        foreach ($clanObjectives as $clanObj) {
            /** @var QuestObjective|null $qo */
            $qo = $objectivesMap[$clanProgress->quest_id][$clanObj->quest_objective_id] ?? null;

            if (! $qo || $qo->type !== 'collect' || (int) $qo->share_item_id !== $shareItemId) {
                continue;
            }

            $decrease = min($qty, $clanObj->amount);
            if ($decrease > 0) {
                $clanObj->decrement('amount', $decrease);
            }
        }
    }
}
