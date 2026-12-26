<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemUse\Handlers;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\GodTreasury\Application\UseCases\EnterGodTreasury;
use App\Modules\Item\Application\DTOs\UseItemResultDTO;
use App\Modules\Item\Application\ItemUse\ItemUseContext;
use App\Modules\Item\Application\ItemUse\ItemUseHandler;
use App\Modules\Share\Domain\Enums\ItemEffectType;

/** Ключ открывает вход в сокровищницу богов. */
final class EnterGodTreasuryUse implements ItemUseHandler
{
    public function __construct(
        private readonly EnterGodTreasury $enterGodTreasury,
    ) {}

    public function supports(ItemUseContext $context): bool
    {
        return $context->backpack->item->itemInfo->effects->pluck('effect_type')->contains(ItemEffectType::OPEN_GOD_TREASURY);
    }

    public function handle(ItemUseContext $context): UseItemResultDTO
    {
        $this->enterGodTreasury->execute($context->user, $context->player, $context->backpack);
        $left = (int) (Backpack::query()->whereKey($context->backpack->id)->value('count') ?? 0);

        return new UseItemResultDTO([
            'status' => 'success',
            'removed' => $left === 0,
            'count' => $left,
            'teleport_url' => route('location'),
        ]);
    }
}
