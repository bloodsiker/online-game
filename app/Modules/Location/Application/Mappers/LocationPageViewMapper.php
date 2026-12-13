<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Mappers;

use App\Modules\Dungeon\Domain\Enums\DungeonRunStatus;
use App\Modules\Influence\Domain\Services\MapInfluenceRequirementService;
use App\Modules\Location\Application\DTOs\LocationDungeonSessionDTO;
use App\Modules\Location\Application\DTOs\LocationMonsterDTO;
use App\Modules\Location\Application\DTOs\LocationMoveDirectionDTO;
use App\Modules\Location\Application\DTOs\LocationNpcDTO;
use App\Modules\Location\Application\DTOs\LocationPageDTO;
use App\Modules\Location\Application\DTOs\LocationPlayerFrameDTO;
use App\Modules\Location\Application\DTOs\LocationStructureActionDTO;
use App\Modules\Location\Application\DTOs\LocationStructureDTO;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationGate;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class LocationPageViewMapper
{
    public function __construct(private readonly MapInfluenceRequirementService $influenceRequirements) {}

    /**
     * Предупреждения ловушек этой локации (config.warning / warning_uk) — выводятся красным под описанием.
     *
     * @return list<string>
     */
    private function trapWarnings(int $locationId): array
    {
        $suffix = app()->getLocale() === 'uk' ? '_uk' : '';

        return LocationTrap::query()
            ->where('location_id', $locationId)
            ->where('is_active', true)
            ->get()
            ->map(static function (LocationTrap $trap) use ($suffix): string {
                $text = trim((string) $trap->setting('warning'.$suffix, ''));

                return $text !== '' ? $text : trim((string) $trap->setting('warning', ''));
            })
            ->filter(static fn (string $text): bool => $text !== '')
            ->unique()
            ->values()
            ->all();
    }

    public function map(
        User $user,
        Location $location,
        StatSheet $playerDecorator,
        ?int $battleId,
        Collection $monsters,
        Collection $locationUsers,
        ?object $dungeonSession,
        int $itemsOnLocationCount,
    ): LocationPageDTO {
        return new LocationPageDTO(
            locationId: $location->id,
            name: (string) $location->name,
            description: (string) $location->description,
            image: $location->image,
            dungeonSession: $this->mapDungeonSession($dungeonSession, $location->id),
            hasBattle: $battleId !== null,
            battleUrl: $battleId !== null ? route('fight', ['id' => $battleId]) : null,
            monsters: $monsters->map(
                static fn ($monster): LocationMonsterDTO => new LocationMonsterDTO(
                    id: (int) $monster->id,
                    name: (string) $monster->monster->name,
                    isBoss: (bool) $monster->monster->isBoss(),
                    infoUrl: route('info.monster', ['id' => $monster->id]),
                    attackUrl: route('fight.attack.monster', ['id' => $monster->id]),
                )
            )->all(),
            npcs: $location->npcs
                ->filter(fn ($npc): bool => $this->influenceRequirements->allowsNpc($user->id, (int) $npc->id))
                ->map(
                    static fn ($npc): LocationNpcDTO => new LocationNpcDTO(
                        id: (int) $npc->id,
                        name: (string) $npc->name,
                        infoUrl: $npc->uuid !== null
                            ? route('info.npc', ['uuid' => $npc->uuid])
                            : null,
                        talkUrl: route('npc', ['id' => $npc->id]),
                    )
                )->all(),
            moves: $this->mapMoves($location),
            itemsOnLocationCount: $itemsOnLocationCount,
            takeItemsUrl: route('take_items'),
            gatheringUrl: $location->dungeon_id === null && $location->map_id !== null
                    ? route('gathering')
                    : null,
            structures: $this->mapStructures($location, $user),
            gateActions: $this->mapGateActions($location, $user),
            locationUsersJson: $this->mapLocationUsersJson($locationUsers),
            playerFrame: new LocationPlayerFrameDTO(
                hpCurrent: (int) $user->player->hp_now,
                hpMax: (int) $playerDecorator->getHpMax(),
                mpCurrent: (int) $user->player->mp_now,
                mpMax: (int) $playerDecorator->getMpMax(),
                experience: (float) $user->player->getPercentExp(),
                level: (int) $user->player->lvl,
            ),
            hasClanMembership: $user->clanMembership !== null,
            warnings: $this->trapWarnings((int) $location->id),
            visualEffect: $location->visual_effect,
        );
    }

    private function mapDungeonSession(?object $dungeonSession, int $locationId): ?LocationDungeonSessionDTO
    {
        if ($dungeonSession === null) {
            return null;
        }

        if ($dungeonSession->dungeon->isEndless()) {
            return $this->mapEndlessSession($dungeonSession, $locationId);
        }

        $isSurvival = $dungeonSession->dungeon->isSurvival();
        $isTower = $dungeonSession->dungeon->isTower();
        $waveCount = $dungeonSession->dungeon->wave_count;
        $currentWave = $isSurvival ? (int) $dungeonSession->current_wave : null;
        $wavesDone = $isSurvival ? (int) $dungeonSession->current_wave - 1 : null;
        $allCleared = $isSurvival && $waveCount !== null && $wavesDone >= $waveCount;
        $canExit = $dungeonSession->dungeon->exit_location_id === $locationId
            || ($isSurvival
                && $waveCount !== null
                && (int) $dungeonSession->current_wave > $waveCount)
            || ($isTower && $dungeonSession->run?->status === DungeonRunStatus::COMPLETED);

        return new LocationDungeonSessionDTO(
            sessionId: (int) $dungeonSession->id,
            name: (string) $dungeonSession->dungeon->name,
            isSurvival: $isSurvival,
            isTower: $isTower,
            currentWave: $currentWave,
            waveCount: $waveCount !== null ? (int) $waveCount : null,
            currentStageNumber: $isTower ? $dungeonSession->run?->currentStage?->number : null,
            currentStageName: $isTower ? $dungeonSession->run?->currentStage?->name : null,
            allCleared: $allCleared,
            expiresAtTimestamp: $isTower
                ? $dungeonSession->run?->stage_expires_at?->timestamp
                : $dungeonSession->expires_at?->timestamp,
            canExit: $canExit,
            exitUrl: route('dungeon.exit'),
        );
    }

    private function mapEndlessSession(object $dungeonSession, int $locationId): LocationDungeonSessionDTO
    {
        $dungeon = $dungeonSession->dungeon;
        $currentWave = (int) $dungeonSession->current_wave;
        $cleared = (int) $dungeonSession->cleared_wave >= $currentWave;
        $atCenter = (int) $dungeon->first_location_id === $locationId;
        $every = max(0, (int) $dungeon->checkpoint_every);
        $doneWave = (int) $dungeonSession->cleared_wave;
        $aliveMonsters = $cleared ? 0 : MonsterOnLocation::query()
            ->where('dungeon_session_id', $dungeonSession->monsterSessionId())
            ->where('active', 1)
            ->count();

        return new LocationDungeonSessionDTO(
            name: (string) $dungeon->name,
            isSurvival: true,
            isTower: false,
            currentWave: $currentWave,
            waveCount: null,
            currentStageNumber: null,
            currentStageName: null,
            allCleared: false,
            expiresAtTimestamp: $dungeonSession->expires_at?->timestamp,
            canExit: $atCenter,
            exitUrl: route('dungeon.exit'),
            sessionId: (int) $dungeonSession->id,
            isEndless: true,
            waveCleared: $cleared,
            pendingGold: (int) $dungeonSession->pending_gold,
            wavesToCheckpoint: $every > 0 ? $every - ($doneWave % $every) : null,
            canStartNextWave: $atCenter && $cleared,
            nextWaveUrl: route('dungeon.next-wave'),
            aliveMonsters: $aliveMonsters,
            checkpointEvery: $every > 0 ? $every : null,
        );
    }

    /**
     * @return array<string, LocationMoveDirectionDTO>
     */
    private function mapMoves(Location $location): array
    {
        return [
            'up' => $this->mapMove($location->up, 'up', 'вверх'),
            'north' => $this->mapMove($location->north, 'north', 'север', 'move-north'),
            'west' => $this->mapMove($location->west, 'west', 'запад', 'move-west'),
            'east' => $this->mapMove($location->east, 'east', 'восток', 'move-east'),
            'south' => $this->mapMove($location->south, 'south', 'юг', 'move-south'),
            'down' => $this->mapMove($location->down, 'down', 'вниз'),
        ];
    }

    private function mapMove(?int $targetId, string $direction, string $label, ?string $elementId = null): LocationMoveDirectionDTO
    {
        return new LocationMoveDirectionDTO(
            available: $targetId !== null,
            url: $targetId !== null ? route('move-to', ['direction' => $direction]) : null,
            label: $label,
            elementId: $elementId,
        );
    }

    /**
     * @return list<LocationStructureActionDTO>
     */
    private function mapGateActions(Location $location, User $user): array
    {
        $actions = [];

        $gates = LocationGate::where('from_location_id', $location->id)
            ->where('mode', 'presence_pass')
            ->with('shareItem')
            ->get();

        foreach ($gates as $gate) {
            if (! $this->influenceRequirements->allowsLocationGate($user->id, (int) $gate->id)) {
                continue;
            }

            $actions[] = new LocationStructureActionDTO(
                label: $gate->button_label ?? 'Пройти',
                url: route('gate-pass', ['gateId' => $gate->id]),
            );
        }

        return $actions;
    }

    /**
     * @return list<LocationStructureDTO>
     */
    private function mapStructures(Location $location, User $user): array
    {
        $structures = [];

        foreach ($location->structures as $structure) {
            if ($structure->isClanWarehouse() && $user->clanMembership === null) {
                continue;
            }

            if ($structure->isClanBank() && $user->clanMembership === null) {
                continue;
            }

            if ($structure->isClanSkillHall() && $user->clanMembership === null) {
                continue;
            }

            $entryUrl = $this->resolveEntryUrl($structure);
            if ($entryUrl === null) {
                continue;
            }

            $actions = [];
            foreach ($structure->actions as $action) {
                if (! ($action->pivot?->is_active ?? true)) {
                    continue;
                }
                $url = $this->resolveActionUrl($structure, (string) $action->alias);
                if ($url === null) {
                    continue;
                }

                $actions[] = new LocationStructureActionDTO(
                    label: (string) $action->name,
                    url: $url,
                    isHeal: $structure->isHeal(),
                );
            }

            $structures[] = new LocationStructureDTO(
                name: (string) $structure->name,
                entryUrl: $entryUrl,
                actions: $actions,
                isHeal: $structure->isHeal(),
                id: (int) $structure->id,
            );
        }

        return $structures;
    }

    private function resolveEntryUrl(object $structure): ?string
    {
        return match (true) {
            $structure->isShop() && $structure->isInfluenceShop() => route('influence.shop', ['structure' => $structure->id]),
            $structure->isShop() => route('shop', ['id' => $structure->id]),
            $structure->isBarterShop() => route('barter_shop', ['id' => $structure->id]),
            $structure->isWarehouse() => route('warehouse', ['id' => $structure->id]),
            $structure->isClanWarehouse() => route('clan.warehouse', ['id' => $structure->id]),
            $structure->isBank() => route('bank', ['id' => $structure->id]),
            $structure->isClanBank() => route('clan.treasury', ['id' => $structure->id]),
            $structure->isClanSkillHall() => route('clan_skill_hall', ['id' => $structure->id]),
            $structure->isClanBoss() => route('clan_boss', ['id' => $structure->id]),
            $structure->isPrison() => route('prison.index', ['id' => $structure->id]),
            $structure->isAuction() => route('auction', ['id' => $structure->id]),
            $structure->isAuctionExchange() => route('auction.exchange', ['id' => $structure->id]),
            $structure->isBlacksmith() => route('blacksmith', ['id' => $structure->id]),
            $structure->isWorkshop() => route('workshop', ['id' => $structure->id]),
            $structure->isToolWorkshop() => route('tool_workshop', ['id' => $structure->id]),
            $structure->isHeal() => route('heal', ['id' => $structure->id]),
            $structure->isMageTower() => route('mage_tower', ['id' => $structure->id]),
            $structure->isHolidayGiftPoint() => route('holiday_gifts.point', ['id' => $structure->id]),
            $structure->isMageTrainer() => route('mage_trainer', ['id' => $structure->id]),
            $structure->isDungeonEntrance() => route('dungeon.show', ['id' => $structure->dungeon_id]),
            default => null,
        };
    }

    private function resolveActionUrl(object $structure, string $alias): ?string
    {
        return match ($alias) {
            'buy' => $structure->isBarterShop()
                ? route('barter_shop', ['id' => $structure->id])
                : route('shop', ['id' => $structure->id]),
            'sell' => route('shop.sell_item', ['id' => $structure->id]),
            'put_item' => $structure->isClanWarehouse()
                ? route('clan.warehouse', ['id' => $structure->id])
                : route('warehouse', ['id' => $structure->id]),
            'take_item' => $structure->isClanWarehouse()
                ? route('clan.warehouse.take', ['id' => $structure->id])
                : route('warehouse.take_item', ['id' => $structure->id]),
            'auction_buy' => route('auction', ['id' => $structure->id]),
            'auction_sell' => route('auction.new_lot', ['id' => $structure->id]),
            'auction_my_lot' => route('auction.my_lot', ['id' => $structure->id]),
            'auction_exchange' => route('auction.exchange', ['id' => $structure->id]),
            'auction_my_orders' => route('auction.my_orders', ['id' => $structure->id]),
            'auction_new_order' => route('auction.new_order', ['id' => $structure->id]),
            'auction_claims' => route('auction.claims', ['id' => $structure->id]),
            'kraft_item' => route('blacksmith', ['id' => $structure->id]),
            'break_item' => route('blacksmith.break', ['id' => $structure->id]),
            'upgrade_item' => route('blacksmith.upgrade', ['id' => $structure->id]),
            'gem_item' => route('blacksmith.gems', ['id' => $structure->id]),
            'rune_item' => route('blacksmith.runes', ['id' => $structure->id]),
            default => $structure->isHeal() ? route('heal', ['id' => $structure->id]) : null,
        };
    }

    private function mapLocationUsersJson(Collection $users): string
    {
        $tenMinutesAgo = Carbon::now()->subMinutes((int) config('game.online_timeout_minutes', 30));

        return json_encode(
            $users->map(function (User $user) use ($tenMinutesAgo): array {
                $clan = $user->clanMembership?->clan;

                return [
                    'clan_id' => $clan?->id,
                    'clan_icon' => $clan?->icon ? Storage::disk('public')->url($clan->icon) : null,
                    'clan_name' => $clan?->name,
                    'chat_mute_title' => $user->activeChatMute?->tooltip(),
                    'chat_mute_expires_at' => $user->activeChatMute?->expires_at?->toIso8601String(),
                    'id' => $user->id,
                    'info_url' => route('info.user', ['id' => $user->id]),
                    'is_online' => ($user->last_online_at?->timestamp ?? 0) > $tenMinutesAgo->timestamp,
                    'lvl' => $user->player->lvl,
                    'name' => $user->name,
                    'time' => $user->last_online_at?->format('H:i') ?? '',
                    'last_online_at' => $user->last_online_at?->toIso8601String(),
                    'afk_since' => $user->afk_since?->toIso8601String(),
                    'afk_message' => $user->afk_message,
                    'location_presence_expires_at' => $user->locationPresenceExpiresAt(),
                ];
            })->values(),
            JSON_UNESCAPED_UNICODE,
        );
    }
}
