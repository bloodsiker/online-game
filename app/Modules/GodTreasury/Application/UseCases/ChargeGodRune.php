<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\UseCases;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasurySettings;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryTier;
use App\Modules\Item\Domain\Exceptions\ItemUseBlockedException;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/**
 * Кнопка «Использовать» у незаряженной руны богов: списывает Искры по цене редкости,
 * забирает одну руну и кладёт в рюкзак заряженную. Вызывается внутри транзакции использования предмета.
 */
final readonly class ChargeGodRune
{
    public function __construct(private BackpackService $backpack) {}

    /** @throws ItemUseBlockedException */
    public function execute(User $user, Backpack $runeSlot): ShareItem
    {
        $tier = GodTreasuryTier::query()->with('charged')
            ->where('rune_share_item_id', (int) $runeSlot->item->share_item_id)->first();
        $spark = GodTreasurySettings::current()?->spark;
        if ($tier === null || $tier->charged === null || $spark === null) {
            throw new ItemUseBlockedException(__('Предмет настроен неверно. Обратитесь к администрации.'), 'god_rune_misconfigured');
        }

        $cost = (int) $tier->spark_cost;
        $have = (int) ($this->backpack->countByShareItemIds($user, [(int) $spark->id])[(int) $spark->id] ?? 0);
        if ($have < $cost) {
            throw new ItemUseBlockedException(
                __('Недостаточно Искр: нужно :need, у вас :have.', ['need' => $cost, 'have' => $have]),
                'god_rune_no_sparks',
            );
        }

        if (! $this->removeSparks($user, (int) $spark->id, $cost)
            || ! $this->backpack->removeItem($user, (int) $runeSlot->item_id, 1)) {
            throw new ItemUseBlockedException(__('Не удалось зарядить руну. Попробуйте ещё раз.'), 'god_rune_conflict');
        }
        $this->backpack->addItemByShareItem($user, $tier->charged, 1);

        return $tier->charged;
    }

    /** Искры могут лежать несколькими стопками — списываем по очереди. */
    private function removeSparks(User $user, int $sparkId, int $cost): bool
    {
        $stacks = Backpack::query()->where('user_id', $user->id)->where('equipped', 0)
            ->whereHas('item', fn ($query) => $query->where('share_item_id', $sparkId))
            ->orderBy('id')->lockForUpdate()->get();
        foreach ($stacks as $stack) {
            $take = min($cost, (int) $stack->count);
            if ($take > 0 && ! $this->backpack->removeItem($user, (int) $stack->item_id, $take)) {
                return false;
            }
            $cost -= $take;
            if ($cost === 0) {
                return true;
            }
        }

        return $cost === 0;
    }
}
