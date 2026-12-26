<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\UseCases;

use App\Modules\GodTreasury\Domain\Enums\TreasuryPhase;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryChest;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRun;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasurySettings;
use App\Modules\Item\Domain\Exceptions\ChestUnavailableException;
use App\Modules\Item\Application\Services\ItemService;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Сундук зала на клетке: открывается сразу, как сундуки в городе, без отмычек. Содержимое — в рюкзак,
 * с шансом время в зале продлевается.
 */
final readonly class OpenHallChest
{
    public function __construct(private ItemService $items) {}

    public static function isTreasuryChest(int $itemId): bool
    {
        return GodTreasuryChest::query()->where('item_id', $itemId)->exists();
    }

    /**
     * @return array{message: string, loot: list<array<string, mixed>>, extended_by: int, ends_at: int}
     *
     * @throws ChestUnavailableException
     */
    public function execute(User $user, int $itemId): array
    {
        return DB::transaction(function () use ($user, $itemId): array {
            $user = User::without('player')->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $run = GodTreasuryRun::query()->with('session')->where('user_id', $user->id)->lockForUpdate()->first();
            if ($run === null || ! $run->isPhaseActive(TreasuryPhase::Hall)) {
                throw new ChestUnavailableException(__('Время в сокровищнице истекло.'));
            }
            $chest = GodTreasuryChest::query()->where('run_id', $run->id)->where('item_id', $itemId)->lockForUpdate()->first();
            $onCell = $chest !== null && DB::table('item_on_locations')
                ->where('item_id', $itemId)
                ->where('location_id', (int) $user->location_id)
                ->where('dungeon_session_id', (int) $run->dungeon_session_id)
                ->exists();
            if (! $onCell) {
                throw new ChestUnavailableException(__('Сундука здесь нет.'));
            }

            $item = Item::query()->with('itemInfo')->whereKey($itemId)->lockForUpdate()->first();
            DB::table('item_on_locations')->where('item_id', $itemId)->delete();
            $chest->delete();
            $loot = $item === null ? [] : $this->items->claimAllChestContents($user, $item);

            $extendedBy = $this->rollExtension($run);
            $message = $loot === [] ? __('Сундук оказался пуст.') : __('Сундук открыт.');
            if ($extendedBy > 0) {
                $message .= ' '.__('Время продлено на :seconds сек.', ['seconds' => $extendedBy]);
            }

            return [
                'message' => $message,
                'loot' => $loot,
                'extended_by' => $extendedBy,
                'ends_at' => $run->phase_ends_at->timestamp,
            ];
        });
    }

    private function rollExtension(GodTreasuryRun $run): int
    {
        $settings = GodTreasurySettings::current();
        $chance = (int) ($settings?->extension_chance_percent ?? 0);
        if ($chance <= 0 || random_int(1, 100) > $chance) {
            return 0;
        }
        $seconds = (int) $settings->extension_seconds;
        $endsAt = $run->phase_ends_at->copy()->addSeconds($seconds);
        $run->update(['phase_ends_at' => $endsAt]);
        $run->session?->update(['expires_at' => $endsAt]);

        return $seconds;
    }
}
