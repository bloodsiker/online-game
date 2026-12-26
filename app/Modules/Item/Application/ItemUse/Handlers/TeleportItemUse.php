<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemUse\Handlers;

use App\Modules\Item\Application\DTOs\UseItemResultDTO;
use App\Modules\Item\Application\ItemUse\ItemUseContext;
use App\Modules\Item\Application\ItemUse\ItemUseHandler;
use App\Modules\Item\Application\UseCases\TeleportByItem;
use App\Modules\Share\Domain\Enums\ItemEffectType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItemEffect;

/** Свиток телепорта переносит на локацию из значения эффекта; сам предмет не тратится. */
final class TeleportItemUse implements ItemUseHandler
{
    public function __construct(
        private readonly TeleportByItem $teleportByItem,
    ) {}

    public function supports(ItemUseContext $context): bool
    {
        return $this->teleportEffect($context) !== null;
    }

    public function handle(ItemUseContext $context): UseItemResultDTO
    {
        $this->teleportByItem->execute(
            $context->user,
            $context->player,
            $context->backpack->item->itemInfo,
            (int) $this->teleportEffect($context)->value,
        );

        return new UseItemResultDTO([
            'status' => 'success',
            'removed' => false,
            'count' => (int) $context->backpack->count,
            'teleport_url' => route('location'),
        ]);
    }

    private function teleportEffect(ItemUseContext $context): ?ShareItemEffect
    {
        return $context->backpack->item->itemInfo->effects->first(
            fn (ShareItemEffect $effect): bool => $effect->effect_type === ItemEffectType::TELEPORT_LOCATION,
        );
    }
}
