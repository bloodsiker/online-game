<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasurySettings;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryTier;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/**
 * Данные для окна подтверждения «Зарядить руну»: какой предмет тратится (Искра),
 * сколько его есть у игрока и сколько нужно для руны этой редкости.
 */
final readonly class GodRuneChargeQuote
{
    public function __construct(private BackpackService $backpack) {}

    /**
     * @param  list<int>  $runeShareItemIds
     * @return array<int, array{name: string, image: string, have: int, need: int}> ключ — share_item_id руны
     */
    public function forRunes(User $user, array $runeShareItemIds): array
    {
        if ($runeShareItemIds === []) {
            return [];
        }
        $spark = GodTreasurySettings::current()?->spark;
        if ($spark === null) {
            return [];
        }
        $costs = GodTreasuryTier::query()->whereIn('rune_share_item_id', $runeShareItemIds)
            ->pluck('spark_cost', 'rune_share_item_id');
        $have = (int) ($this->backpack->countByShareItemIds($user, [(int) $spark->id])[(int) $spark->id] ?? 0);

        $quotes = [];
        foreach ($costs as $runeId => $cost) {
            $quotes[(int) $runeId] = [
                'name' => (string) $spark->name,
                'image' => asset($spark->image),
                'have' => $have,
                'need' => (int) $cost,
            ];
        }

        return $quotes;
    }
}
