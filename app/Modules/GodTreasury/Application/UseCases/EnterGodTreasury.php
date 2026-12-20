<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\UseCases;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Battle\Infrastructure\Persistence\BattleRepository;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\GodTreasury\Domain\Enums\TreasuryPhase;
use App\Modules\GodTreasury\Domain\Services\MechanismAssignment;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryKey;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryMap;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRun;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRunMechanism;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasurySettings;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryTier;
use App\Modules\Item\Domain\Enums\LocationItemInteractionType;
use App\Modules\Item\Domain\Exceptions\ItemUseBlockedException;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\LockpickingAttempt;
use App\Modules\Location\Infrastructure\Persistence\Models\GatheringAttempt;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Structure\Prison\Application\Services\DetentionService;
use App\Modules\User\Domain\Events\UserLocationChanged;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * «Открыть руну»: руна тратится, выбирается случайная карта её редкости, создаётся личная закрытая копия
 * (сессия подземелья без похода, срок — поиск ключей), ключи раскладываются по случайным клеткам,
 * печатям случайно назначаются ключи, игрок переносится на случайную клетку.
 * Вызывается внутри транзакции использования предмета.
 */
final readonly class EnterGodTreasury
{
    public function __construct(
        private BattleRepository $battles,
        private DetentionService $detention,
        private MechanismAssignment $assignment,
        private BackpackService $backpack,
    ) {}

    /** @throws ItemUseBlockedException */
    public function execute(User $user, Player $player, Backpack $chargedSlot): GodTreasuryRun
    {
        $tier = GodTreasuryTier::query()->where('charged_share_item_id', (int) $chargedSlot->item->share_item_id)->first();
        $keyIds = GodTreasuryKey::shareItemIds();
        $map = $tier === null ? null : $this->pickMap((int) $tier->id, count($keyIds));
        $hallId = GodTreasurySettings::current()?->hall_location_id;
        $grid = $map === null || $hallId === null ? [] : Location::query()
            ->where('dungeon_id', $map->dungeon_id)
            ->whereKeyNot((int) $hallId)
            ->orderBy('id')->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        if ($tier === null || $map === null || $grid === []) {
            throw new ItemUseBlockedException(__('Сокровищница ещё не готова.'), 'god_treasury_not_ready');
        }
        $slotIds = $map->slots->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $startId = in_array((int) $map->start_location_id, $grid, true) ? (int) $map->start_location_id : null;
        // Ключи не кладём на стартовую клетку — иначе первый ключ достаётся даром.
        $keyCells = $startId === null || count($grid) === 1 ? $grid : array_values(array_diff($grid, [$startId]));
        if (DungeonSession::query()->where('user_id', $user->id)->exists()) {
            throw new ItemUseBlockedException(__('Сначала покиньте подземелье.'), 'god_treasury_in_dungeon');
        }
        if ($message = $this->detention->blockLeaving($user)) {
            throw new ItemUseBlockedException($message, 'god_treasury_detention');
        }
        if ($this->battles->hasLivingPlayerInActiveBattle((int) $user->id, (int) $user->location_id)) {
            throw new ItemUseBlockedException(__('Нельзя открыть руну во время боя.'), 'god_treasury_in_battle');
        }
        if (! $this->backpack->removeItem($user, (int) $chargedSlot->item_id, 1)) {
            throw new ItemUseBlockedException(__('Предмет не найден.'), 'god_treasury_no_rune');
        }

        // Строка похода прошлого входа могла пережить сессию (каскад не сработал) — она мешает уникальности.
        GodTreasuryRun::query()->where('user_id', $user->id)->delete();

        $endsAt = now()->addSeconds((int) $tier->keys_phase_seconds);
        $session = DungeonSession::query()->create([
            'dungeon_id' => (int) $map->dungeon_id,
            'user_id' => (int) $user->id,
            'return_location_id' => (int) $user->location_id,
            'entered_at' => now(),
            'expires_at' => $endsAt,
        ]);
        $run = GodTreasuryRun::query()->create([
            'user_id' => (int) $user->id,
            'dungeon_session_id' => (int) $session->id,
            'tier_id' => (int) $tier->id,
            'map_id' => (int) $map->id,
            'phase' => TreasuryPhase::Keys,
            'phase_ends_at' => $endsAt,
        ]);
        foreach ($this->assignment->assign($slotIds, $keyIds) as $slotId => $keyId) {
            GodTreasuryRunMechanism::query()->create(['run_id' => $run->id, 'slot_id' => $slotId, 'key_share_item_id' => $keyId]);
        }
        foreach ($keyIds as $keyId) {
            $item = Item::query()->create(['share_item_id' => $keyId]);
            DB::table('item_on_locations')->insert([
                'item_id' => $item->id,
                'location_id' => $keyCells[array_rand($keyCells)],
                'dungeon_session_id' => $session->id,
                'loot_owner_id' => $user->id,
                'count' => 1,
                'interaction_type' => LocationItemInteractionType::PICKUP->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->movePlayer($user, $player, $startId ?? $grid[array_rand($grid)]);

        return $run;
    }

    /** Случайная включённая карта редкости, на которой печатей ровно столько, сколько ключей. */
    private function pickMap(int $tierId, int $keyCount): ?GodTreasuryMap
    {
        if ($keyCount === 0) {
            return null;
        }
        $maps = GodTreasuryMap::query()->with('slots')
            ->where('tier_id', $tierId)->where('is_active', true)->get()
            ->filter(static fn (GodTreasuryMap $map): bool => $map->slots->count() === $keyCount);

        return $maps->isEmpty() ? null : $maps->random();
    }

    private function movePlayer(User $user, Player $player, int $locationId): void
    {
        $oldLocationId = (int) $user->location_id;
        GatheringAttempt::query()->where('player_id', $player->id)->delete();
        LockpickingAttempt::query()->where('player_id', $player->id)->delete();

        $user->prev_location_id = $oldLocationId;
        $user->location_id = $locationId;
        $user->save();

        Cache::forget('who:users_on_location:'.$oldLocationId);
        Cache::forget('who:users_on_location:'.$locationId);
        UserLocationChanged::dispatch((int) $user->id);
    }
}
