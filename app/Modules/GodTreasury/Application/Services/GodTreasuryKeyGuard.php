<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryKey;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** В Сокровищнице богов в руках может быть только один ключ: второй остаётся лежать. */
final readonly class GodTreasuryKeyGuard
{
    public function blockReason(User $user, int $shareItemId): ?string
    {
        $keyIds = GodTreasuryKey::shareItemIds();
        if (! in_array($shareItemId, $keyIds, true)) {
            return null;
        }

        return $this->heldKey($user, $keyIds) !== null ? self::message() : null;
    }

    /** @param  list<int>|null  $keyIds */
    public function heldKey(User $user, ?array $keyIds = null): ?Backpack
    {
        $keyIds ??= GodTreasuryKey::shareItemIds();
        if ($keyIds === []) {
            return null;
        }

        return Backpack::query()->with('item')->where('user_id', $user->id)
            ->whereHas('item', static fn ($query) => $query->whereIn('share_item_id', $keyIds))
            ->orderBy('id')->first();
    }

    public static function message(): string
    {
        return __('У вас уже есть ключ. Сначала примените его.');
    }
}
