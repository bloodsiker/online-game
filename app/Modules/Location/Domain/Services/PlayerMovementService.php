<?php

namespace App\Modules\Location\Domain\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Battle\Infrastructure\Persistence\BattleRepository;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonGate;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Influence\Domain\Services\MapInfluenceRequirementService;
use App\Modules\Location\Application\DTOs\MoveResultDTO;
use App\Modules\Location\Application\Services\TrapService;
use App\Modules\Location\Application\Services\TrapStuckService;
use App\Modules\Location\Infrastructure\Persistence\Models\GatheringAttempt;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationGate;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Application\Services\FatigueService;
use App\Modules\Player\Domain\Services\PlayerEquipmentLoader;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerLocationAccess;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Prison\Application\Services\DetentionService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final readonly class PlayerMovementService
{
    public function __construct(
        private BackpackService $backpackService,
        private PlayerEquipmentLoader $equipmentLoader,
        private BattleRepository $battleRepository,
        private DetentionService $detentionService,
        private ?MapInfluenceRequirementService $influenceRequirements = null,
    ) {}

    public function move(User $user, string $direction): MoveResultDTO
    {
        if ($detentionMessage = $this->detentionService->blockLeaving($user)) {
            return MoveResultDTO::blocked($detentionMessage);
        }

        if ($sleepMessage = app(FatigueService::class)->sleepMessage($user->player)) {
            return MoveResultDTO::blocked($sleepMessage);
        }

        // Трясина: пока герой увяз, уйти с локации нельзя.
        if ($stuckMessage = app(TrapStuckService::class)->blockMessage($user)) {
            return MoveResultDTO::blocked($stuckMessage);
        }

        $location = $user->currentLocation;

        if ($this->battleRepository->hasLivingPlayerInActiveBattle($user->id, $location->id)) {
            return MoveResultDTO::blocked(__('Нельзя покинуть локацию во время боя.'));
        }

        if (! $location->$direction) {
            return MoveResultDTO::blocked(__('Нельзя идти в этом направлении'));
        }

        $this->equipmentLoader->load($user->player);
        $backpackUsed = $this->backpackService->getCountableItemsCount($user);

        if ($backpackUsed > $user->getBagCount()) {
            return MoveResultDTO::blocked(__('У вас перегружен рюкзак. Нельзя перемещаться.'));
        }

        $destLocation = Location::find($location->$direction);

        // Check if destination location is locked (quest lock)
        if ($destLocation && $destLocation->is_locked) {
            $hasAccess = PlayerLocationAccess::where('player_id', $user->player->id)
                ->where('location_id', $destLocation->id)
                ->exists();

            if (! $hasAccess) {
                return MoveResultDTO::blocked(__('Проход закрыт. Для доступа необходимо выполнить квест.'));
            }
        }

        // Check dungeon gates
        if ($destLocation) {
            $gate = DungeonGate::where('from_location_id', $location->id)
                ->where('to_location_id', $destLocation->id)
                ->first();

            if ($gate !== null) {
                $blocked = $this->checkGate($gate, $user);
                if ($blocked !== null) {
                    return MoveResultDTO::blocked($blocked);
                }
            }

            $locationGate = LocationGate::where('from_location_id', $location->id)
                ->where('to_location_id', $destLocation->id)
                ->first();

            if ($locationGate !== null) {
                $blocked = $this->checkLocationGate($locationGate, $user);
                if ($blocked !== null) {
                    return MoveResultDTO::blocked($blocked);
                }
            }
        }

        $capacity = $user->getBagCount();
        $speedModifier = $this->getSpeedModifier($backpackUsed, $capacity);

        $trap = app(TrapService::class)->onLeave($user, (int) $location->id, $direction, $location->$direction !== null ? (int) $location->$direction : null);
        if ($trap->died) {
            return $this->diedOnTrap($user, (string) $trap->message());
        }

        // Ловушка не пустила (пелена): героя выбрасывает в другую локацию или он остаётся на месте.
        if ($trap->stopped) {
            if ($trap->redirectLocationId === null || ! $this->applyMove($user, $trap->redirectLocationId)) {
                return MoveResultDTO::blocked((string) $trap->message());
            }

            return MoveResultDTO::success(speedModifier: $speedModifier, notice: $trap->message());
        }

        if (! $this->applyMove($user, $location->$direction)) {
            return MoveResultDTO::blocked(__('Нельзя покинуть локацию во время боя.'));
        }

        // Зональные ловушки (ядовитая вода, трясина…) срабатывают уже на новой локации.
        $entered = $destLocation !== null ? app(TrapService::class)->onEnter($user, $destLocation) : null;
        $notice = implode(' ', array_filter([$trap->message(), $entered?->message()]));
        if ($entered?->died) {
            return $this->diedOnTrap($user, $notice);
        }

        return MoveResultDTO::success(speedModifier: $speedModifier, notice: $notice !== '' ? $notice : null);
    }

    /** Финализатор смерти уже перенёс игрока на точку возрождения карты — подтягиваем свежую локацию. */
    private function diedOnTrap(User $user, string $message): MoveResultDTO
    {
        $oldLocationId = (int) $user->location_id;
        $user->refresh();
        Cache::forget('who:users_on_location:'.$oldLocationId);
        Cache::forget('who:users_on_location:'.$user->location_id);

        return MoveResultDTO::blocked($message);
    }

    private function checkGate(DungeonGate $gate, User $user): ?string
    {
        return match ($gate->unlock_type) {
            'area_cleared' => $this->checkAreaCleared($gate, $user),
            'boss_item' => $this->checkBossItem($gate, $user),
            default => null,
        };
    }

    private function checkAreaCleared(DungeonGate $gate, User $user): ?string
    {
        $session = DungeonSession::where('user_id', $user->id)->first();

        $query = MonsterOnLocation::where('location_id', $gate->from_location_id)
            ->where('active', 1);

        if ($session !== null) {
            $query->where('dungeon_session_id', $session->monsterSessionId());
        } else {
            $query->whereNull('dungeon_session_id');
        }

        if ($query->count() > 0) {
            return __('Проход заблокирован. Уничтожьте всех монстров в этой зоне.');
        }

        return null;
    }

    private function checkBossItem(DungeonGate $gate, User $user): ?string
    {
        if ($gate->boss_share_item_id === null) {
            return null;
        }

        $shareItem = ShareItem::find($gate->boss_share_item_id);
        if ($shareItem === null) {
            return null;
        }

        $hasItem = $this->backpackService->getItem($user, $shareItem) !== null;
        if (! $hasItem) {
            return __('Проход заблокирован. Нужен ключ от босса.');
        }

        return null;
    }

    private function checkLocationGate(LocationGate $gate, User $user): ?string
    {
        if ($this->influenceRequirements !== null && ! $this->influenceRequirements->allowsLocationGate($user->id, $gate->id)) {
            return __('Проход закрыт. Недостаточно влияния на территории.');
        }

        if ($gate->mode === 'teleport_use') {
            return __('Проход закрыт. Нужно использовать ключ из инвентаря.');
        }

        $shareItem = ShareItem::find($gate->share_item_id);
        if ($shareItem === null) {
            return null;
        }

        $hasItem = $this->backpackService->getItem($user, $shareItem) !== null;
        if (! $hasItem) {
            return __('Проход закрыт. Нужен специальный предмет.');
        }

        return null;
    }

    private function applyMove(User $user, int $newLocationId): bool
    {
        $oldLocationId = (int) $user->location_id;

        $moved = DB::transaction(function () use ($user, $newLocationId): bool {
            $freshUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ((int) $freshUser->location_id !== (int) $user->location_id
                || $this->battleRepository->hasLivingPlayerInActiveBattle($freshUser->id, $freshUser->location_id)) {
                return false;
            }

            GatheringAttempt::query()->where('player_id', $user->player->id)->delete();

            $freshUser->prev_location_id = $freshUser->location_id;
            $freshUser->location_id = $newLocationId;
            $freshUser->save();

            // Синхронізуємо передану модель: після move() вона читається мапером.
            $user->prev_location_id = $freshUser->prev_location_id;
            $user->location_id = $freshUser->location_id;

            return true;
        });
        if (! $moved) {
            return false;
        }

        // Інвалідуємо список "хто на локації" для обох локацій.
        Cache::forget('who:users_on_location:'.$oldLocationId);
        Cache::forget('who:users_on_location:'.$newLocationId);
        $dungeonRunId = DungeonSession::query()->where('user_id', $user->id)->value('dungeon_run_id');
        if ($dungeonRunId !== null) {
            Cache::forget('who:users_on_location:'.$oldLocationId.':run:'.$dungeonRunId);
            Cache::forget('who:users_on_location:'.$newLocationId.':run:'.$dungeonRunId);
        }

        return true;
    }

    private function getSpeedModifier(int $used, int $capacity): float
    {
        $ratio = $capacity > 0 ? $used / $capacity : 2;

        return match (true) {
            $ratio <= 1.0 => 1.0,
            $ratio <= 1.2 => 0.8,
            $ratio <= 1.5 => 0.5,
            default => 0.2,
        };
    }
}
