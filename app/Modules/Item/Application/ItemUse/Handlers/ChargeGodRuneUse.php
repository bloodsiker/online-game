<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemUse\Handlers;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\GodTreasury\Application\UseCases\ChargeGodRune;
use App\Modules\Item\Application\DTOs\UseItemResultDTO;
use App\Modules\Item\Application\ItemUse\ItemUseContext;
use App\Modules\Item\Application\ItemUse\ItemUseHandler;
use App\Modules\Share\Domain\Enums\ItemEffectType;

/** Камень сокровищницы богов заряжает руну. */
final class ChargeGodRuneUse implements ItemUseHandler
{
    public function __construct(
        private readonly ChargeGodRune $chargeGodRune,
    ) {}

    public function supports(ItemUseContext $context): bool
    {
        return $context->backpack->item->itemInfo->effects->pluck('effect_type')->contains(ItemEffectType::CHARGE_GOD_RUNE);
    }

    public function handle(ItemUseContext $context): UseItemResultDTO
    {
        $charged = $this->chargeGodRune->execute($context->user, $context->backpack);
        $left = (int) (Backpack::query()->whereKey($context->backpack->id)->value('count') ?? 0);

        return new UseItemResultDTO([
            'status' => 'success',
            'removed' => $left === 0,
            'count' => $left,
            'inventory_changed' => true,
            'message' => __('Руна заряжена: :name.', ['name' => $charged->name]),
        ]);
    }
}
