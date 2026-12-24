<?php

declare(strict_types=1);

namespace App\Modules\Location\Domain\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Domain\Enums\BattleStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Influence\Domain\Services\MapInfluenceBonusService;
use App\Modules\Item\Infrastructure\Persistence\Models\LockpickingAttempt;
use App\Modules\Location\Application\DTOs\GatheringActionResultDTO;
use App\Modules\Location\Application\Jobs\BroadcastGatheringMapUpdate;
use App\Modules\Location\Domain\Events\GatheringMapUpdated;
use App\Modules\Location\Infrastructure\Persistence\Models\GatheringAttempt;
use App\Modules\Location\Infrastructure\Persistence\Models\GatheringNode;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\MapGatheringResource;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerEquipment;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerSkill;
use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Premium\Domain\Enums\PremiumBonus;
use App\Modules\Share\Domain\Enums\GatheringToolFamily;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use App\Modules\Skill\Infrastructure\Persistence\Models\SkillLevelRequirement;
use App\Modules\TreasureHunt\Infrastructure\Persistence\Models\TreasureHunt;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class GatheringService
{
    private const PROFESSION_NAMES = ['Травник', 'Рыбак', 'Геолог', 'Лесоруб'];

    public function __construct(
        private readonly BackpackService $backpackService,
        private readonly ChatService $chatService,
        private readonly ?MapInfluenceBonusService $influenceBonusService = null,
    ) {}

    public function state(User $user): array
    {
        $user->loadMissing(['currentLocation.map', 'player']);
        $location = $user->currentLocation;
        $blocked = $this->areaBlockReason($user, $location);

        if ($blocked !== null) {
            $this->cancelForPlayer((int) $user->player->id);

            return [
                'enabled' => false,
                'message' => $blocked,
                'serverTime' => now()->toIso8601String(),
                'nodes' => [],
                'professions' => $this->professionStates($user->player),
                'activeAttempt' => null,
            ];
        }

        $this->deleteExpiredAttempts();
        $this->cancelIfContextChanged($user);
        $this->synchronizeNodes((int) $location->map_id);

        $activeAttempt = GatheringAttempt::query()
            ->where('player_id', $user->player->id)
            ->where('expires_at', '>', now())
            ->first();

        $nodes = GatheringNode::query()
            ->whereHas('mapResource', fn ($query) => $query->where('map_id', $location->map_id))
            ->where(fn ($query) => $query->whereNull('respawn_at')->orWhere('respawn_at', '<=', now()))
            ->with([
                'mapResource.resource.skill',
                'attempts' => fn ($query) => $query->where('expires_at', '>', now()),
            ])
            ->orderBy('id')
            ->get()
            ->map(fn (GatheringNode $node): array => $this->nodeState($user, $node))
            ->values()
            ->all();

        return [
            'enabled' => true,
            'message' => null,
            'serverTime' => now()->toIso8601String(),
            'nodes' => $nodes,
            'professions' => $this->professionStates($user->player),
            'activeAttempt' => $activeAttempt === null ? null : [
                'nodeId' => (int) $activeAttempt->gathering_node_id,
                'startedAt' => $activeAttempt->created_at->toIso8601String(),
                'completesAt' => $activeAttempt->completes_at->toIso8601String(),
                'expiresAt' => $activeAttempt->expires_at->toIso8601String(),
            ],
        ];
    }

    /** @return array{available: bool, message: ?string} */
    public function availability(User $user): array
    {
        $user->loadMissing('currentLocation.map');
        $location = $user->currentLocation;

        if ($location === null || $location->map_id === null || $location->map === null || ! $location->map->has_gathering_field) {
            return [
                'available' => false,
                'message' => __('На этой локации невозможно добывать ресурсы.'),
            ];
        }

        if ($location->dungeon_id !== null) {
            return [
                'available' => false,
                'message' => __('В инстансах добыча ресурсов недоступна.'),
            ];
        }

        return [
            'available' => true,
            'message' => null,
        ];
    }

    public function start(User $user, int $nodeId): GatheringActionResultDTO
    {
        try {
            return DB::transaction(function () use ($user, $nodeId): GatheringActionResultDTO {
                $lockedPlayer = Player::query()->whereKey($user->player->id)->lockForUpdate()->first();
                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->first();
                if ($lockedPlayer === null || $lockedUser === null) {
                    return $this->failure(__('Игрок не найден.'), 404);
                }

                $lockedUser->setRelation('player', $lockedPlayer);
                $lockedUser->load('currentLocation.map');
                $location = $lockedUser->currentLocation;
                $blocked = $this->areaBlockReason($lockedUser, $location);
                if ($blocked !== null) {
                    return $this->failure($blocked, 422);
                }

                $this->deleteExpiredAttempts();
                if (GatheringAttempt::query()->where('player_id', $lockedPlayer->id)->exists()) {
                    return $this->failure(__('Сначала завершите текущую добычу.'), 409);
                }

                $node = GatheringNode::query()
                    ->whereKey($nodeId)
                    ->lockForUpdate()
                    ->with(['mapResource.resource.skill'])
                    ->first();
                if ($node === null || (int) $node->mapResource->map_id !== (int) $location->map_id) {
                    return $this->failure(__('Ресурс не найден на этой карте.'), 404);
                }

                if ($node->respawn_at !== null && $node->respawn_at->isFuture()) {
                    return $this->failure(__('Этот ресурс ещё не появился.'), 409);
                }

                $resource = $node->mapResource->resource;
                $resourceBlock = $this->resourceBlockReason($lockedPlayer, $resource);
                if ($resourceBlock !== null) {
                    return $this->failure($resourceBlock, 422);
                }

                $bonusPercent = ($this->equippedToolBonusPercent($lockedPlayer, (string) $resource->gathering_tool_family) ?? 0)
                    + ($this->influenceBonusService?->for($lockedUser->id, (int) $location->map_id)->gatheringSpeedPercent ?? 0);
                $bonusPercent += app(PremiumBonusService::class)
                    ->value($lockedUser->id, PremiumBonus::GATHERING_SPEED);
                $seconds = $this->effectiveGatheringSeconds($resource, $bonusPercent);
                $completesAt = now()->addSeconds($seconds);
                $attempt = GatheringAttempt::create([
                    'player_id' => $lockedPlayer->id,
                    'gathering_node_id' => $node->id,
                    'location_id' => $location->id,
                    'completes_at' => $completesAt,
                    'expires_at' => $completesAt->copy()->addSeconds(GatheringAttempt::CLAIM_GRACE_SECONDS),
                ]);

                GatheringMapUpdated::dispatch((int) $node->mapResource->map_id, (int) $node->id, 'attempt-started');
                BroadcastGatheringMapUpdate::dispatch(
                    (int) $node->mapResource->map_id,
                    (int) $node->id,
                    'attempt-expired',
                )->delay($attempt->expires_at)->afterCommit();

                return new GatheringActionResultDTO(
                    ok: true,
                    message: sprintf(__('Вы начали добывать «%s».'), $resource->name),
                    data: [
                        'attempt' => [
                            'nodeId' => (int) $node->id,
                            'startedAt' => $attempt->created_at->toIso8601String(),
                            'completesAt' => $attempt->completes_at->toIso8601String(),
                            'expiresAt' => $attempt->expires_at->toIso8601String(),
                        ],
                    ],
                );
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            return $this->failure(__('Этот ресурс уже занят.'), 409);
        }
    }

    public function complete(User $user): GatheringActionResultDTO
    {
        return DB::transaction(function () use ($user): GatheringActionResultDTO {
            $attempt = GatheringAttempt::query()
                ->where('player_id', $user->player->id)
                ->lockForUpdate()
                ->with(['node.mapResource.resource.skill'])
                ->first();

            if ($attempt === null) {
                return $this->failure(__('Активная добыча не найдена.'), 404);
            }

            $mapId = (int) $attempt->node->mapResource->map_id;
            $nodeId = (int) $attempt->gathering_node_id;

            $player = Player::query()->whereKey($user->player->id)->lockForUpdate()->firstOrFail();
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedUser->setRelation('player', $player);
            $lockedUser->load('currentLocation.map');

            if ($attempt->expires_at->isPast()) {
                $attempt->delete();
                GatheringMapUpdated::dispatch($mapId, $nodeId, 'attempt-expired');

                return $this->failure(__('Время завершения добычи истекло.'), 409);
            }

            if ($attempt->completes_at->isFuture()) {
                return $this->failure(__('Добыча ещё не завершена.'), 409);
            }

            if ((int) $lockedUser->location_id !== (int) $attempt->location_id) {
                $attempt->delete();
                GatheringMapUpdated::dispatch($mapId, $nodeId, 'attempt-cancelled');

                return $this->failure(__('Добыча отменена из-за перехода на другую локацию.'), 409);
            }

            $blocked = $this->areaBlockReason($lockedUser, $lockedUser->currentLocation);
            if ($blocked !== null) {
                $attempt->delete();
                GatheringMapUpdated::dispatch($mapId, $nodeId, 'attempt-cancelled');

                return $this->failure($blocked, 422);
            }

            $node = GatheringNode::query()
                ->whereKey($attempt->gathering_node_id)
                ->lockForUpdate()
                ->with(['mapResource.resource.skill', 'mapResource.resource.itemHasItems'])
                ->firstOrFail();
            if ($node->respawn_at !== null && $node->respawn_at->isFuture()) {
                $attempt->delete();
                GatheringMapUpdated::dispatch($mapId, $nodeId, 'attempt-finished');

                return new GatheringActionResultDTO(
                    ok: false,
                    message: __('Добыча не удалась: ресурс уже собран другим игроком.'),
                );
            }

            $resource = $node->mapResource->resource;
            $resourceBlock = $this->resourceBlockReason($player, $resource);
            if ($resourceBlock !== null) {
                $attempt->delete();
                GatheringMapUpdated::dispatch($mapId, $nodeId, 'attempt-cancelled');

                return $this->failure($resourceBlock, 422);
            }

            $doubleChance = $this->equippedToolDoubleChancePercent($player, (string) $resource->gathering_tool_family) ?? 0;
            $isDouble = $doubleChance > 0 && random_int(1, 100) <= $doubleChance;
            $count = $isDouble ? 2 : 1;

            $backpackItem = $this->backpackService->addItemByShareItem($lockedUser, $resource, $count);
            $bonusRewards = $this->rollBonusResources($lockedUser, $resource, $mapId);
            $resourceMessage = new LocalizedChatMessage('chat.gathering_resource', [
                'name' => $resource->name, 'count' => $count, 'backpack_count' => (int) $backpackItem->count,
            ]);
            $bonusMessage = '';
            if ($bonusRewards !== []) {
                $bonusParts = [];
                foreach ($bonusRewards as $bonus) {
                    if ($bonusParts !== []) {
                        $bonusParts[] = '; ';
                    }
                    $bonusParts[] = new LocalizedChatMessage('chat.gathering_resource', [
                        'name' => $bonus['name'], 'count' => $bonus['count'], 'backpack_count' => $bonus['backpackCount'],
                    ]);
                }
                $bonusMessage = new LocalizedChatMessage('chat.gathering_bonus', ['resources' => $bonusParts]);
            }
            $this->chatService->sendLootToUser($lockedUser, new LocalizedChatMessage('chat.gathering', ['resource' => $resourceMessage, 'bonus' => $bonusMessage]));
            $profession = $this->awardExperience($player, $resource->skill, max(1, (int) $resource->skill_exp));
            $this->incrementGatheringStat($player, (int) $resource->id, $count);

            [$x, $y] = $this->randomPosition($node->mapResource, (float) $node->x_percent, (float) $node->y_percent);
            $node->x_percent = $x;
            $node->y_percent = $y;
            $node->respawn_at = now()->addSeconds(max(1, (int) $resource->gathering_respawn_seconds));
            $node->save();
            $attempt->delete();

            GatheringMapUpdated::dispatch($mapId, $nodeId, 'resource-collected');
            BroadcastGatheringMapUpdate::dispatch($mapId, $nodeId, 'resource-respawned')
                ->delay($node->respawn_at)
                ->afterCommit();

            $message = $isDouble
                ? sprintf(__('Удача! Получено: %s ×2 · опыт +%d.'), $resource->name, max(1, (int) $resource->skill_exp))
                : sprintf(__('Получено: %s ×1 · опыт +%d.'), $resource->name, max(1, (int) $resource->skill_exp));
            if ($bonusRewards !== []) {
                $message .= __(' Также найдено: ').implode(', ', array_map(
                    fn (array $bonus): string => sprintf('%s ×%d', $bonus['name'], $bonus['count']),
                    $bonusRewards,
                )).'.';
            }

            return new GatheringActionResultDTO(
                ok: true,
                message: $message,
                data: [
                    'reward' => [
                        'shareItemId' => (int) $resource->id,
                        'name' => (string) $resource->name,
                        'image' => $this->gatheringImage($resource),
                        'count' => $count,
                        'isDouble' => $isDouble,
                    ],
                    'bonusRewards' => $bonusRewards,
                    'profession' => $profession,
                    'respawnAt' => $node->respawn_at->toIso8601String(),
                ],
            );
        });
    }

    public function cancel(User $user): GatheringActionResultDTO
    {
        $deleted = $this->cancelForPlayer((int) $user->player->id);

        return new GatheringActionResultDTO(
            ok: true,
            message: $deleted > 0 ? __('Добыча отменена.') : __('Активной добычи нет.'),
        );
    }

    public function cancelForPlayer(int $playerId): int
    {
        $attempts = GatheringAttempt::query()
            ->where('player_id', $playerId)
            ->with('node.mapResource')
            ->get();

        if ($attempts->isEmpty()) {
            return 0;
        }

        $deleted = GatheringAttempt::query()->whereKey($attempts->modelKeys())->delete();
        $this->broadcastAttemptUpdates($attempts, 'attempt-cancelled');

        return $deleted;
    }

    private function synchronizeNodes(int $mapId): void
    {
        $configIds = MapGatheringResource::query()->where('map_id', $mapId)->pluck('id');

        foreach ($configIds as $configId) {
            DB::transaction(function () use ($configId): void {
                $config = MapGatheringResource::query()->whereKey($configId)->lockForUpdate()->first();
                if ($config === null) {
                    return;
                }

                $missing = max(0, $config->max_active - $config->nodes()->count());
                for ($index = 0; $index < $missing; $index++) {
                    [$x, $y] = $this->randomPosition($config);
                    $config->nodes()->create([
                        'x_percent' => $x,
                        'y_percent' => $y,
                    ]);
                }
            });
        }
    }

    private function nodeState(User $user, GatheringNode $node): array
    {
        $resource = $node->mapResource->resource;
        $blocked = $this->resourceBlockReason($user->player, $resource);
        $gatheredByOtherPlayer = $node->attempts->contains(
            fn (GatheringAttempt $attempt): bool => (int) $attempt->player_id !== (int) $user->player->id,
        );

        $bonusPercent = $resource->gathering_tool_family !== null
            ? ($this->equippedToolBonusPercent($user->player, $resource->gathering_tool_family) ?? 0)
            : 0;
        $bonusPercent += ($this->influenceBonusService
            ?->for($user->id, (int) $node->mapResource->map_id)
            ->gatheringSpeedPercent ?? 0);
        $bonusPercent += app(PremiumBonusService::class)
            ->value($user->id, PremiumBonus::GATHERING_SPEED);

        return [
            'id' => (int) $node->id,
            'name' => (string) $resource->name,
            'description' => (string) ($resource->description ?? ''),
            'image' => $this->gatheringImage($resource),
            'rarity' => $resource->rarity->value,
            'rarityLabel' => __($resource->rarity->label()),
            'rarityColor' => $resource->rarity->color(),
            'x' => (float) $node->x_percent,
            'y' => (float) $node->y_percent,
            'gatherTime' => $this->effectiveGatheringSeconds($resource, $bonusPercent),
            'respawnTime' => max(1, (int) $resource->gathering_respawn_seconds),
            'requiredLevel' => max(1, (int) $resource->skill_lvl),
            'experience' => max(1, (int) $resource->skill_exp),
            'professionId' => (int) $resource->skill_id,
            'professionName' => (string) $resource->skill?->name,
            'toolName' => $this->toolFamilyLabel($resource->gathering_tool_family),
            'busy' => $gatheredByOtherPlayer,
            'gatheringPlayersCount' => $node->attempts->count(),
            'ownedByPlayer' => $node->attempts->contains(
                fn (GatheringAttempt $attempt): bool => (int) $attempt->player_id === (int) $user->player->id,
            ),
            'canGather' => $blocked === null,
            'blockedReason' => $blocked,
        ];
    }

    /**
     * Побочные предметы, которые могут выпасть вместе с основным ресурсом
     * (например, смола вместе с бревном) — использует тот же `itemHasItems`,
     * что и содержимое сундуков.
     *
     * @return list<array{shareItemId: int, name: string, image: string, count: int, backpackCount: int}>
     */
    private function rollBonusResources(User $user, ShareItem $resource, int $mapId): array
    {
        $bonuses = [];
        $influenceChance = $this->influenceBonusService?->for($user->id, $mapId)->bonusResourceChancePercent ?? 0;
        $influenceChance += app(PremiumBonusService::class)
            ->value($user->id, PremiumBonus::BONUS_RESOURCE);

        foreach ($resource->itemHasItems as $bonusItem) {
            $chance = min(100, max(0, (float) $bonusItem->pivot->drop_chance + $influenceChance));
            if (random_int(1, 100000) / 1000 > $chance) {
                continue;
            }

            $count = random_int((int) $bonusItem->pivot->min_count, (int) $bonusItem->pivot->max_count);
            $backpackItem = $this->backpackService->addItemByShareItem($user, $bonusItem, $count);

            $bonuses[] = [
                'shareItemId' => (int) $bonusItem->id,
                'name' => (string) $bonusItem->name,
                'image' => $this->gatheringImage($bonusItem),
                'count' => $count,
                'backpackCount' => (int) $backpackItem->count,
            ];
        }

        return $bonuses;
    }

    private function gatheringImage(ShareItem $resource): string
    {
        return $resource->transparent_image ?? (string) $resource->image;
    }

    private function resourceBlockReason(Player $player, ShareItem $resource): ?string
    {
        if (! $resource->type->isGatheringResource()
            || $resource->skill === null
            || $resource->skill->type !== 'peaceful'
            || $resource->gathering_time_seconds === null
            || $resource->gathering_respawn_seconds === null
            || $resource->gathering_tool_family === null) {
            return __('Ресурс настроен не полностью.');
        }

        $playerSkill = $this->ensureProfession($player, $resource->skill);
        if ($playerSkill->lvl < max(1, (int) $resource->skill_lvl)) {
            return sprintf(__('Требуется %s %d уровня.'), $resource->skill->name, max(1, (int) $resource->skill_lvl));
        }

        if ($this->equippedToolBonusPercent($player, $resource->gathering_tool_family) === null) {
            return sprintf(__('Возьмите в руку инструмент «%s».'), $this->toolFamilyLabel($resource->gathering_tool_family));
        }

        return null;
    }

    private function areaBlockReason(User $user, ?Location $location): ?string
    {
        if ($location === null || $location->map_id === null) {
            return __('Эта локация не привязана к карте.');
        }

        if ($location->dungeon_id !== null) {
            return __('В инстансах добыча ресурсов недоступна.');
        }

        if ((int) $user->player->hp_now <= 0) {
            return __('Мёртвый персонаж не может добывать ресурсы.');
        }

        if ($this->hasActiveBattle((int) $user->id, (int) $location->id)) {
            return __('Во время боя добыча ресурсов недоступна.');
        }

        if (TreasureHunt::isSearching((int) $user->id)) {
            return __('treasure.busy_search');
        }

        if (LockpickingAttempt::query()
            ->where('player_id', $user->player->id)
            ->where('expires_at', '>', now())
            ->exists()) {
            return __('Сначала завершите взлом сундука.');
        }

        return null;
    }

    /** Наибольший gathering_speed_bonus_percent среди инструментов нужного семейства в руках игрока, либо null, если такого инструмента нет. */
    private function equippedToolBonusPercent(Player $player, string $toolFamily): ?int
    {
        $equipment = PlayerEquipment::query()
            ->where('player_id', $player->id)
            ->with(['handLeft.itemInfo', 'handRight.itemInfo'])
            ->first();

        $bonuses = collect([$equipment?->handLeft?->itemInfo, $equipment?->handRight?->itemInfo])
            ->filter(fn (?ShareItem $item): bool => $item !== null && $item->tool_family === $toolFamily)
            ->map(fn (ShareItem $item): int => max(0, (int) $item->gathering_speed_bonus_percent));

        return $bonuses->isEmpty() ? null : $bonuses->max();
    }

    /** Наибольший gathering_double_chance_percent среди инструментов нужного семейства в руках игрока, либо null, если такого инструмента нет. */
    private function equippedToolDoubleChancePercent(Player $player, string $toolFamily): ?int
    {
        $equipment = PlayerEquipment::query()
            ->where('player_id', $player->id)
            ->with(['handLeft.itemInfo', 'handRight.itemInfo'])
            ->first();

        $chances = collect([$equipment?->handLeft?->itemInfo, $equipment?->handRight?->itemInfo])
            ->filter(fn (?ShareItem $item): bool => $item !== null && $item->tool_family === $toolFamily)
            ->map(fn (ShareItem $item): int => max(0, (int) $item->gathering_double_chance_percent));

        return $chances->isEmpty() ? null : $chances->max();
    }

    private function effectiveGatheringSeconds(ShareItem $resource, float $bonusPercent): int
    {
        $base = max(1, (int) $resource->gathering_time_seconds);
        $multiplier = 1 - min(100, max(0, $bonusPercent)) / 100;

        return max(1, (int) round($base * $multiplier));
    }

    private function toolFamilyLabel(?string $toolFamily): string
    {
        $label = GatheringToolFamily::tryFrom((string) $toolFamily)?->label();

        return $label === null ? __('неизвестный инструмент') : __($label);
    }

    private function hasActiveBattle(int $userId, int $locationId): bool
    {
        return BattleDetail::query()
            ->where('user_id', $userId)
            ->where('status', BattleDetailStatus::LIFE->value)
            ->whereHas('battle', fn ($query) => $query
                ->where('status', BattleStatus::ACTIVE->value)
                ->where('location_id', $locationId))
            ->exists();
    }

    private function ensureProfession(Player $player, Skill $skill): PlayerSkill
    {
        $requirement = SkillLevelRequirement::query()
            ->where('skill_id', $skill->id)
            ->where('lvl', 1)
            ->first();

        return PlayerSkill::query()->firstOrCreate(
            ['player_id' => $player->id, 'skill_id' => $skill->id],
            [
                'lvl' => 1,
                'exp' => 0,
                'exp_up' => $requirement?->exp_required ?? 100,
                'exp_diff' => $requirement?->exp_diff ?? 100,
            ],
        );
    }

    private function awardExperience(Player $player, Skill $skill, int $amount): array
    {
        $playerSkill = PlayerSkill::query()
            ->where('player_id', $player->id)
            ->where('skill_id', $skill->id)
            ->lockForUpdate()
            ->first() ?? $this->ensureProfession($player, $skill);

        $playerSkill->exp += max(1, $amount);
        while ($playerSkill->exp >= $playerSkill->exp_up) {
            $nextLevel = $playerSkill->lvl + 1;
            $requirement = SkillLevelRequirement::query()
                ->where('skill_id', $skill->id)
                ->where('lvl', $nextLevel)
                ->first();

            if ($requirement === null) {
                break;
            }

            $playerSkill->lvl = $nextLevel;
            $playerSkill->exp_up = $requirement->exp_required;
            $playerSkill->exp_diff = $requirement->exp_diff;
        }
        $playerSkill->save();

        return $this->professionState($playerSkill);
    }

    /**
     * Копится по каждому ресурсу отдельно (не агрегированно по профессии) для отображения на
     * /character/professions — не сбрасывается и не связано с уровнем/опытом навыка.
     */
    private function incrementGatheringStat(Player $player, int $shareItemId, int $count): void
    {
        DB::table('player_gathering_stats')->upsert(
            [[
                'player_id' => $player->id,
                'share_item_id' => $shareItemId,
                'total_gathered' => $count,
                'created_at' => now(),
                'updated_at' => now(),
            ]],
            ['player_id', 'share_item_id'],
            ['total_gathered' => DB::raw('total_gathered + '.$count), 'updated_at' => now()],
        );
    }

    private function professionStates(Player $player): array
    {
        $skills = Skill::query()
            ->where('type', 'peaceful')
            ->whereIn('name->ru', self::PROFESSION_NAMES)
            ->get()
            ->sortBy(fn (Skill $skill): int => array_search($skill->getTranslation('name', 'ru'), self::PROFESSION_NAMES, true))
            ->values();
        // Состояние опрашивается часто: профессии игрока одним запросом, а не по 3 запроса на каждую.
        $playerSkills = PlayerSkill::query()
            ->where('player_id', $player->id)
            ->whereIn('skill_id', $skills->modelKeys())
            ->get()
            ->keyBy('skill_id');

        return $skills
            ->map(function (Skill $skill) use ($player, $playerSkills): array {
                $playerSkill = $playerSkills->get($skill->id) ?? $this->ensureProfession($player, $skill);

                return $this->professionState($playerSkill->setRelation('skill', $skill));
            })
            ->all();
    }

    private function professionState(PlayerSkill $playerSkill): array
    {
        $playerSkill->loadMissing('skill');
        $levelStart = max(0, $playerSkill->exp_up - $playerSkill->exp_diff);

        return [
            'id' => (int) $playerSkill->skill_id,
            'name' => (string) $playerSkill->skill->name,
            'level' => (int) $playerSkill->lvl,
            'experience' => (int) $playerSkill->exp,
            'levelExperience' => max(0, (int) $playerSkill->exp - $levelStart),
            'levelExperienceRequired' => max(1, (int) $playerSkill->exp_diff),
        ];
    }

    private function randomPosition(MapGatheringResource $config, ?float $previousX = null, ?float $previousY = null): array
    {
        for ($attempt = 0; $attempt < 24; $attempt++) {
            $x = random_int($config->min_x * 100, $config->max_x * 100) / 100;
            $y = random_int($config->min_y * 100, $config->max_y * 100) / 100;

            if ($previousX === null || $previousY === null || hypot($x - $previousX, $y - $previousY) >= 18) {
                return [$x, $y];
            }
        }

        return [$x, $y];
    }

    private function deleteExpiredAttempts(): void
    {
        $attempts = GatheringAttempt::query()
            ->where('expires_at', '<=', now())
            ->with('node.mapResource')
            ->get();

        if ($attempts->isEmpty()) {
            return;
        }

        GatheringAttempt::query()->whereKey($attempts->modelKeys())->delete();
        $this->broadcastAttemptUpdates($attempts, 'attempt-expired');
    }

    private function cancelIfContextChanged(User $user): void
    {
        $hasChangedContext = GatheringAttempt::query()
            ->where('player_id', $user->player->id)
            ->where('location_id', '!=', $user->location_id)
            ->exists();

        if ($hasChangedContext) {
            $this->cancelForPlayer((int) $user->player->id);
        }
    }

    private function broadcastAttemptUpdates(iterable $attempts, string $reason): void
    {
        $sent = [];

        foreach ($attempts as $attempt) {
            $mapId = (int) ($attempt->node?->mapResource?->map_id ?? 0);
            $nodeId = (int) ($attempt->gathering_node_id ?? 0);
            $key = $mapId.':'.$nodeId;

            if ($mapId < 1 || $nodeId < 1 || isset($sent[$key])) {
                continue;
            }

            $sent[$key] = true;
            GatheringMapUpdated::dispatch($mapId, $nodeId, $reason);
        }
    }

    private function failure(string $message, int $httpCode): GatheringActionResultDTO
    {
        return new GatheringActionResultDTO(ok: false, message: $message, httpCode: $httpCode);
    }
}
