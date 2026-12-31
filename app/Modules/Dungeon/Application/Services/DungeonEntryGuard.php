<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Dungeon\Domain\Contracts\DungeonCooldownRepository;
use App\Modules\Dungeon\Domain\Contracts\DungeonSessionRepository;
use App\Modules\Dungeon\Domain\Enums\DungeonCooldownType;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Structure\Prison\Application\Services\DetentionService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use RuntimeException;

/** Вход в данж: проверка условий (уровень, ключ, откаты, тюрьма, активная сессия), списание ключа и откаты после входа. */
final class DungeonEntryGuard
{
    public function __construct(
        private readonly DungeonCooldownRepository $cooldownRepository,
        private readonly DungeonSessionRepository $sessionRepository,
        private readonly BackpackService $backpackService,
        private readonly DetentionService $detentionService,
    ) {}

    public function validateEntry(Dungeon $dungeon, User $user): void
    {
        if ($detentionMessage = $this->detentionService->blockLeaving($user)) {
            throw new RuntimeException($detentionMessage);
        }

        if (! $dungeon->is_active) {
            throw new RuntimeException('Данж недоступен.');
        }

        if ($dungeon->first_location_id === null) {
            throw new RuntimeException('Данж ещё не настроен (нет первой локации).');
        }

        $player = $user->player;
        if ($player->lvl < $dungeon->min_level) {
            throw new RuntimeException('Ваш уровень слишком низкий для этого данжа.');
        }

        if ($this->sessionRepository->existsForUser($user->id)) {
            throw new RuntimeException('Вы уже находитесь в данже.');
        }

        if ($dungeon->entry_location_id !== null && $user->location_id !== $dungeon->entry_location_id) {
            throw new RuntimeException('Чтобы войти, вы должны быть у входа в данж.');
        }

        if ($this->cooldownRepository->isPersonalOnCooldown($dungeon->id, $user->id)) {
            throw new RuntimeException('Данж ещё на перезарядке.');
        }

        if ($dungeon->hasGlobalCooldown() && $this->cooldownRepository->isGlobalOnCooldown($dungeon->id)) {
            throw new RuntimeException('Данж временно недоступен (глобальный кулдаун).');
        }

        if ($dungeon->requiresKey()) {
            $hasKey = $this->backpackService->getItem($user, $dungeon->entryItem) !== null;
            if (! $hasKey) {
                throw new RuntimeException('Нет ключа для входа в этот данж.');
            }
        }
    }

    public function consumeEntryKey(Dungeon $dungeon, User $user): void
    {
        if ($dungeon->requiresKey()) {
            $this->backpackService->removeItemByShareItem($user, $dungeon->entryItem, 1);
        }
    }

    public function applyPersonalCooldown(Dungeon $dungeon, int $userId): void
    {
        if ($dungeon->cooldown_type === DungeonCooldownType::PERSONAL) {
            $this->cooldownRepository->setPersonal(
                $dungeon->id,
                $userId,
                now()->addSeconds($dungeon->cooldown_seconds),
            );
        }
    }

    public function applyGlobalCooldown(Dungeon $dungeon): void
    {
        if ($dungeon->hasGlobalCooldown()) {
            $this->cooldownRepository->setGlobal($dungeon->id, now()->addSeconds($dungeon->cooldown_seconds));
        }
    }
}
