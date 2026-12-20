<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\Listeners;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Dungeon\Domain\Events\DungeonSessionClosed;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryChest;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryKey;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRun;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use Illuminate\Support\Facades\DB;

/**
 * Сессия сокровищницы закрыта (выход, конец времени): ключи из рюкзака и невскрытые сундуки
 * исчезают, строка похода удаляется. Ключи на земле убирает сам координатор подземелий.
 */
final readonly class CleanupGodTreasuryRun
{
    public function handle(DungeonSessionClosed $event): void
    {
        DB::transaction(function () use ($event): void {
            // Ссылка на сессию к этому моменту уже обнулена — поход у игрока один.
            $run = GodTreasuryRun::query()->where('user_id', $event->userId)->lockForUpdate()->first();
            if ($run === null || ($run->dungeon_session_id !== null && (int) $run->dungeon_session_id !== $event->sessionId)) {
                return;
            }
            $keyIds = GodTreasuryKey::shareItemIds();
            $heldKeys = $keyIds === [] ? collect() : Backpack::query()->where('user_id', $event->userId)
                ->whereHas('item', static fn ($query) => $query->whereIn('share_item_id', $keyIds))
                ->pluck('item_id');
            if ($heldKeys->isNotEmpty()) {
                Backpack::query()->where('user_id', $event->userId)->whereIn('item_id', $heldKeys)->delete();
                Item::query()->whereIn('id', $heldKeys)->delete();
            }

            $chestItems = GodTreasuryChest::query()->where('run_id', $run->id)->pluck('item_id');
            GodTreasuryChest::query()->where('run_id', $run->id)->delete();
            if ($chestItems->isNotEmpty()) {
                DB::table('item_on_locations')->whereIn('item_id', $chestItems)->delete();
                DB::table('item_in_chest')->whereIn('chest_id', $chestItems)->delete();
                Item::query()->whereIn('id', $chestItems)->delete();
            }
            DB::table('god_treasury_run_mechanisms')->where('run_id', $run->id)->delete();
            $run->delete();
        });
    }
}
