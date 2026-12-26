<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\UseCases;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Application\DTOs\UseItemInputDTO;
use App\Modules\Item\Application\DTOs\UseItemResultDTO;
use App\Modules\Item\Application\ItemUse\Handlers\ChargeGodRuneUse;
use App\Modules\Item\Application\ItemUse\Handlers\EnterGodTreasuryUse;
use App\Modules\Item\Application\ItemUse\Handlers\LocationGateUse;
use App\Modules\Item\Application\ItemUse\Handlers\RegularEffectsUse;
use App\Modules\Item\Application\ItemUse\Handlers\TeleportItemUse;
use App\Modules\Item\Application\ItemUse\ItemUseContext;
use App\Modules\Item\Application\ItemUse\ItemUseHandler;
use App\Modules\Item\Domain\Exceptions\ItemUseBlockedException;
use App\Modules\Item\Domain\Exceptions\ItemUseRejectedException;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Использование предмета из рюкзака. Блокирует строки игрока (и цели дебаффа) и предмет,
 * затем отдаёт предмет первому подходящему сценарию — порядок важен: врата, руна, сокровищница,
 * телепорт, обычные эффекты.
 */
final class UseBackpackItem
{
    /** @var list<ItemUseHandler> */
    private readonly array $handlers;

    public function __construct(
        LocationGateUse $locationGate,
        ChargeGodRuneUse $chargeGodRune,
        EnterGodTreasuryUse $enterGodTreasury,
        TeleportItemUse $teleport,
        RegularEffectsUse $regularEffects,
    ) {
        $this->handlers = [$locationGate, $chargeGodRune, $enterGodTreasury, $teleport, $regularEffects];
    }

    /** @throws ItemUseBlockedException лимит или кулдаун использования */
    public function execute(User $actor, int $itemId, UseItemInputDTO $input): UseItemResultDTO
    {
        $targetOwnerId = $input->targetPlayerId > 0
            ? Player::query()->whereKey($input->targetPlayerId)->value('user_id')
            : null;

        try {
            return DB::transaction(fn (): UseItemResultDTO => $this->use($actor, $itemId, $input, $targetOwnerId), attempts: 3);
        } catch (ItemUseRejectedException $rejected) {
            // Отказы случаются до первых записей — откат транзакции ничего не теряет.
            return UseItemResultDTO::error($rejected->getMessage(), $rejected->status);
        }
    }

    private function use(User $actor, int $itemId, UseItemInputDTO $input, ?int $targetOwnerId): UseItemResultDTO
    {
        // Строки блокируются по возрастанию id — два встречных использования не ловят взаимоблокировку.
        $users = collect([$actor->id, $targetOwnerId])->filter()->unique()->sort()->mapWithKeys(
            fn ($userId): array => [$userId => User::without('player')->whereKey($userId)->lockForUpdate()->first()],
        );
        $user = $users->get($actor->id);
        abort_unless($user?->player_id !== null, 404);
        $targetUser = $users->get($targetOwnerId);
        $players = collect([$user->player_id, $targetUser?->player_id])->filter()->unique()->sort()->mapWithKeys(
            fn ($playerId): array => [$playerId => Player::query()->whereKey($playerId)->lockForUpdate()->first()],
        );
        $player = $players->get($user->player_id);
        abort_unless($player !== null && (int) $player->user_id === (int) $user->id, 404);
        $player->setRelation('user', $user);
        $user->setRelation('player', $player);

        $backpack = Backpack::with(['item.itemInfo.effects.targetItem', 'item.itemInfo.buffs.effect', 'item.itemInfo.debuffs.effect'])
            ->where('user_id', $user->id)
            ->where('item_id', $itemId)
            ->where('equipped', 0)
            ->lockForUpdate()
            ->first();

        if (! $backpack) {
            throw new ItemUseRejectedException(__('Предмет не найден.'));
        }

        if ($backpack->item->itemInfo->type === ShareItemType::CONTAINER) {
            throw new ItemUseRejectedException(__('item-container.open_from_backpack'));
        }

        $context = new ItemUseContext(
            user: $user,
            player: $player,
            backpack: $backpack,
            input: $input,
            targetUser: $targetUser,
            targetPlayer: $players->get($targetUser?->player_id),
        );

        foreach ($this->handlers as $handler) {
            if ($handler->supports($context)) {
                return $handler->handle($context);
            }
        }

        throw new ItemUseRejectedException(__('Этот предмет нельзя использовать здесь.'));
    }
}
