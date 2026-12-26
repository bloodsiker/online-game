<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemUse\Handlers;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\Services\Combat\BattleEffectService;
use App\Modules\Item\Application\DTOs\UseItemResultDTO;
use App\Modules\Item\Application\ItemEffect\ItemEffectStrategyFactory;
use App\Modules\Item\Application\ItemEffect\Strategies\ExpandWarehouseStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\GrantPremiumStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\GrantReputationStrategy;
use App\Modules\Item\Application\ItemUse\ItemUseContext;
use App\Modules\Item\Application\ItemUse\ItemUseHandler;
use App\Modules\Item\Application\Services\BackpackItemConsumption;
use App\Modules\Item\Application\Services\ItemCertificateChoices;
use App\Modules\Item\Application\Services\ItemUsagePolicyService;
use App\Modules\Item\Application\Services\PlayerRaceChange;
use App\Modules\Item\Application\UseCases\UnequipItem;
use App\Modules\Item\Domain\Exceptions\ItemUseRejectedException;
use App\Modules\Player\Application\Services\PlayerRevivalService;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Quest\Application\Services\QuestProgressService;
use App\Modules\Race\Infrastructure\Persistence\Models\Race;
use App\Modules\Race\Infrastructure\Persistence\Models\RaceAvatar;
use App\Modules\Share\Domain\Enums\ItemEffectType;
use Illuminate\Support\Collection;

/**
 * Обычное использование: мгновенные эффекты (стратегии ItemEffect), баффы на себя, дебаффы на игрока рядом,
 * сертификаты смены имени/расы/аватара и квестовое использование. Последний обработчик в цепочке.
 */
final class RegularEffectsUse implements ItemUseHandler
{
    public function __construct(
        private readonly QuestProgressService $quests,
        private readonly ItemUsagePolicyService $usagePolicy,
        private readonly PlayerRevivalService $revival,
        private readonly PlayerStatService $stats,
        private readonly BattleEffectService $battleEffects,
        private readonly UnequipItem $unequipItem,
        private readonly ItemCertificateChoices $certificates,
        private readonly PlayerRaceChange $raceChange,
        private readonly BackpackItemConsumption $consumption,
    ) {}

    public function supports(ItemUseContext $context): bool
    {
        return true;
    }

    public function handle(ItemUseContext $context): UseItemResultDTO
    {
        $user = $context->user;
        $player = $context->player;
        $backpack = $context->backpack;
        $itemInfo = $backpack->item->itemInfo;

        $instantEffects = $itemInfo->effects->filter(fn ($e) => $e->effect_type->isInstant());
        $itemBuffs = $itemInfo->buffs;
        $itemDebuffs = $itemInfo->debuffs;
        $isRenameCert = $this->hasEffect($itemInfo->effects, ItemEffectType::RENAME_NAME);
        $isChangeRaceCert = $this->hasEffect($itemInfo->effects, ItemEffectType::CHANGE_RACE);
        $isChangeAvatarCert = $this->hasEffect($itemInfo->effects, ItemEffectType::CHANGE_AVATAR);
        $hasRegularEffect = $instantEffects->isNotEmpty() || $itemBuffs->isNotEmpty() || $itemDebuffs->isNotEmpty()
            || $isRenameCert || $isChangeRaceCert || $isChangeAvatarCert;
        $questUsePlan = $this->quests->prepareItemUse($player, (int) $backpack->item->share_item_id);

        if (! $hasRegularEffect && $questUsePlan === []) {
            throw new ItemUseRejectedException(__('Этот предмет нельзя использовать здесь.'));
        }

        $restoresLostExp = $this->hasEffect($instantEffects, ItemEffectType::RESTORE_LOST_EXP);
        $revivalEffectId = null;
        if ($restoresLostExp) {
            $revivalActive = $this->revival->findActiveRedeemable($player);
            if ($revivalActive === null) {
                // Проверяем здесь, а не только внутри стратегии: предмет
                // многоразовый, и заряд не должен списываться впустую.
                throw new ItemUseRejectedException(__('Эффект «Возрождение» неактивен — потерянного при смерти опыта для возврата нет.'));
            }

            // Берём id до апдейта: стратегия сама удаляет строку эффекта,
            // а фронту нужно знать, какую иконку снять из effectsContainer.
            $revivalEffectId = $revivalActive->frontendId();
        }

        $target = $itemDebuffs->isNotEmpty() ? $this->debuffTarget($context) : null;
        $newName = $isRenameCert ? $this->certificates->newName($user, $context->input->newName) : null;
        $newRace = $isChangeRaceCert ? $this->certificates->newRace($player, $context->input->newRaceId) : null;
        $newAvatar = $isChangeAvatarCert ? $this->certificates->newAvatar($user, $player, $context->input->newAvatarId) : null;

        $this->usagePolicy->reserveUse($player, $itemInfo);

        $questUse = $this->quests->progressPreparedItemUse($questUsePlan);

        $stats = $this->stats->resolve($player);
        $expBefore = (int) $player->exp;
        $freeStatsBefore = (int) $player->free_stats;
        $respecsStats = $this->hasEffect($instantEffects, ItemEffectType::RESPEC_STATS);

        // Eternum и подобные: можно использовать сразу несколько штук из стопки.
        $bulkQuantity = $instantEffects->isNotEmpty()
            && $instantEffects->every(fn ($e) => $e->effect_type->supportsBulkUse())
            && $itemBuffs->isEmpty() && $itemDebuffs->isEmpty()
            ? max(1, min($context->input->quantity, (int) $backpack->count))
            : 1;
        $reputationGranted = 0;
        $premiumGrant = null;
        $warehouseExpansion = null;

        foreach ($instantEffects as $effectModel) {
            $effect = $effectModel->toValueObject();
            $strategy = ItemEffectStrategyFactory::make($effect->type);
            if ($strategy instanceof GrantReputationStrategy) {
                $reputationGranted += $strategy->grant($player, $effect, $bulkQuantity, (string) $itemInfo->name);

                continue;
            }
            if ($strategy instanceof GrantPremiumStrategy) {
                $premiumGrant = $strategy->grant($player, $effect);

                continue;
            }
            if ($strategy instanceof ExpandWarehouseStrategy) {
                $expansion = $strategy->expand($player, $effect);
                $warehouseExpansion = [
                    'added' => ($warehouseExpansion['added'] ?? 0) + $expansion['added'],
                    'capacity' => $expansion['capacity'],
                    'max' => $expansion['max'],
                ];

                continue;
            }
            $strategy->apply($player, $effect, $stats->getHpMax(), $stats->getMpMax());
        }

        // «Свиток перерождения»: после сброса характеристик снимаем всю экипировку — прежние требования
        // предметов к статам больше не выполняются, игрок надевает вещи заново под новую раскладку.
        $unequippedAll = false;
        if ($respecsStats && (int) $player->free_stats > $freeStatsBefore) {
            Backpack::query()
                ->where('user_id', $user->id)
                ->where('equipped', 1)
                ->pluck('item_id')
                ->each(fn (int $equippedItemId) => $this->unequipItem->execute($user, $equippedItemId));
            $unequippedAll = true;
        }

        $effectResult = new AttackResultDTO;
        foreach ($itemBuffs as $itemBuff) {
            $this->battleEffects->applyEffectToPlayer($itemBuff->effect, $player, null, $effectResult, $itemBuff->duration_seconds);
        }

        foreach ($itemDebuffs as $itemDebuff) {
            $this->battleEffects->applyEffectToPlayer($itemDebuff->effect, $target, null, $effectResult, $itemDebuff->duration_seconds);
        }

        if ($newName !== null) {
            $user->name = $newName;
            $user->save();
        }

        $raceChangeRefund = $newRace !== null ? $this->raceChange->apply($player, $newRace) : 0;

        if ($newAvatar !== null) {
            $profile = $user->profile ?? $user->profile()->create([]);
            $profile->avatar = $newAvatar->image_path;
            $profile->save();
        }

        // Механизм (PRODUCE_ITEM) остаётся в рюкзаке — частоту ограничивает лимит использования.
        $keepsItem = $instantEffects->contains(fn ($e) => $e->effect_type->keepsItem());
        // Механизм выдал новые предметы — фронту нужно перерисовать рюкзак.
        $changesInventory = $this->hasEffect($instantEffects, ItemEffectType::PRODUCE_ITEM);

        if ($bulkQuantity > 1) {
            ['removed' => $removed, 'count' => $newCount] = $this->consumption->consumeStack($backpack, $bulkQuantity);
        } elseif (! $keepsItem && ($hasRegularEffect || $questUse['consume'])) {
            ['removed' => $removed, 'count' => $newCount] = $this->consumption->consumeOne($backpack);
        } else {
            $removed = false;
            $newCount = (int) $backpack->count;
        }

        $player->refresh();
        $stats = $this->stats->resolve($player);
        $expRestored = $restoresLostExp ? max(0, (int) $player->exp - $expBefore) : 0;
        $freeStatsRefunded = $respecsStats ? max(0, (int) $player->free_stats - $freeStatsBefore) : 0;
        $diamondsCredited = (int) $instantEffects->filter(
            fn ($effect) => $effect->effect_type === ItemEffectType::GRANT_DIAMONDS,
        )->sum('value');
        if ($diamondsCredited > 0) {
            $user->refresh();
        }

        return new UseItemResultDTO([
            'status' => 'success',
            'removed' => $removed,
            'count' => $newCount,
            'hp_now' => $player->hp_now,
            'hp_max' => $stats->getHpMax(),
            'mp_now' => $player->mp_now,
            'mp_max' => $stats->getMpMax(),
            'lvl' => $player->lvl,
            'experience' => $player->getPercentExp(),
            'exp_restored' => $expRestored,
            'free_stats_refunded' => $freeStatsRefunded,
            ...($diamondsCredited > 0 ? ['diamond' => (float) $user->diamond, 'diamonds_credited' => $diamondsCredited] : []),
            'new_name' => $newName,
            'new_race' => $newRace?->name,
            'new_avatar_url' => $newAvatar?->image_url,
            ...($changesInventory || $unequippedAll ? ['reload_backpack' => true] : []),
            // «Сфера премиума»: после применения открываем страницу статуса премиума.
            ...($premiumGrant !== null ? ['open_url' => route('premium.status', absolute: false)] : []),
            ...($warehouseExpansion !== null ? ['warehouse_capacity' => $warehouseExpansion['capacity'], 'warehouse_added' => $warehouseExpansion['added']] : []),
            'message' => $this->successMessage(
                diamondsCredited: $diamondsCredited,
                producedItems: $changesInventory ? $instantEffects : null,
                reputationGranted: $reputationGranted,
                premiumGrant: $premiumGrant,
                warehouseExpansion: $warehouseExpansion,
                newName: $newName,
                newRace: $newRace,
                raceChangeRefund: $raceChangeRefund,
                newAvatar: $newAvatar,
                expRestored: $expRestored,
                freeStatsRefunded: $freeStatsRefunded,
                questMessage: $questUse['messages'][0] ?? null,
            ),
            'quest_messages' => $questUse['messages'],
            'blessings' => array_map(
                static fn ($effect): array => $effect->toArray(),
                $effectResult->getPlayerEffects(),
            ),
            // Иконки effectsContainer на странице героя, которые нужно снять
            // сразу, не дожидаясь ближайшего heartbeat — см. RestoreLostExpStrategy.
            'removed_effects' => $revivalEffectId !== null && $expRestored > 0
                ? [$revivalEffectId]
                : [],
        ]);
    }

    /** Дебафф накладывается только на другого игрока в сети на той же локации. */
    private function debuffTarget(ItemUseContext $context): Player
    {
        $target = $context->targetPlayer;
        $targetUser = $context->targetUser;
        $user = $context->user;

        if ($target === null || (int) $target->id !== $context->input->targetPlayerId
            || (int) $target->id === (int) $context->player->id
            || (int) $target->user_id !== (int) $targetUser->id
            || (int) $targetUser->location_id !== (int) $user->location_id
            || $targetUser->last_online_at === null
            || $targetUser->last_online_at->lt(now()->subMinutes((int) config('game.online_timeout_minutes', 30)))) {
            throw new ItemUseRejectedException(__('Выберите другого игрока в вашей локации.'));
        }

        $target->setRelation('user', $targetUser);
        $targetUser->setRelation('player', $target);

        return $target;
    }

    private function hasEffect(Collection $effects, ItemEffectType $type): bool
    {
        return $effects->contains(fn ($effect) => $effect->effect_type === $type);
    }

    /**
     * @param  array{level: int, expires_at: \DateTimeInterface}|null  $premiumGrant
     * @param  array{added: int, capacity: int, max: int}|null  $warehouseExpansion
     */
    private function successMessage(
        int $diamondsCredited,
        ?Collection $producedItems,
        int $reputationGranted,
        ?array $premiumGrant,
        ?array $warehouseExpansion,
        ?string $newName,
        ?Race $newRace,
        int $raceChangeRefund,
        ?RaceAvatar $newAvatar,
        int $expRestored,
        int $freeStatsRefunded,
        ?string $questMessage,
    ): ?string {
        return match (true) {
            $diamondsCredited > 0 => __('На ваш счёт начислено :amount бриллиантов.', ['amount' => $diamondsCredited]),
            $producedItems !== null => $producedItems
                ->filter(fn ($e) => $e->effect_type === ItemEffectType::PRODUCE_ITEM)
                ->map(fn ($e): string => __('Получено: :item × :count.', ['item' => (string) $e->targetItem?->name, 'count' => (int) $e->value]))
                ->implode(' '),
            $reputationGranted > 0 => __('Получено репутации: +:points.', ['points' => $reputationGranted]),
            $premiumGrant !== null => __('Премиум :level уровня активен до :date.', [
                'level' => $premiumGrant['level'],
                'date' => $premiumGrant['expires_at']->format('d.m.Y H:i'),
            ]),
            $warehouseExpansion !== null => __('Личное хранилище расширено на :added ячеек. Теперь доступно: :capacity.', [
                'added' => $warehouseExpansion['added'],
                'capacity' => $warehouseExpansion['capacity'],
            ]),
            $newName !== null => sprintf(__('Имя изменено на «%s».'), $newName),
            $newRace !== null => sprintf(
                __('Раса изменена на «%s»! Возвращено свободных очков для распределения: %d.'),
                $newRace->name,
                $raceChangeRefund,
            ),
            $newAvatar !== null => __('Аватар изменён.'),
            $expRestored > 0 => sprintf(__('Возвращено потерянного опыта: %s.'), number_format($expRestored, 0, '.', ' ')),
            $freeStatsRefunded > 0 => sprintf(
                __('Характеристики сброшены! Возвращено свободных очков для распределения: %d. Расовый прирост не затронут. Все предметы сняты.'),
                $freeStatsRefunded,
            ),
            default => $questMessage,
        };
    }
}
