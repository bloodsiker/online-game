<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\UseCases;

use App\Modules\GodTreasury\Domain\Enums\TreasuryPhase;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryChest;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRun;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRunMechanism;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasurySettings;
use App\Modules\Item\Domain\Enums\LocationItemInteractionType;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\User\Domain\Events\UserLocationChanged;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Дверь в зал на карте сокровищницы: после четырёх печатей переносит в зал, включает таймер руны и прячет сундуки по клеткам зала. */
final readonly class EnterHall
{
    public function execute(User $user): string
    {
        return DB::transaction(function () use ($user): string {
            $user = User::without('player')->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $settings = GodTreasurySettings::current();
            $run = GodTreasuryRun::query()->with(['mechanisms', 'tier', 'session', 'map'])->where('user_id', $user->id)->lockForUpdate()->first();
            if ($run === null || ! $run->isPhaseActive(TreasuryPhase::Keys)) {
                return __('Время поиска ключей истекло.');
            }
            // Свой зал редкости, а если его нет — общий из настроек.
            $hallId = $run->tier?->hall_location_id ?? $settings?->hall_location_id;
            $hallDungeonId = $hallId === null ? null : Location::query()->whereKey((int) $hallId)->value('dungeon_id');
            if ($hallDungeonId === null || $run->map === null) {
                return __('Сокровищница ещё не готова.');
            }
            if ((int) $user->location_id !== (int) $run->map->door_location_id) {
                return __('Здесь нет двери в зал.');
            }
            if ($run->mechanisms->contains(static fn (GodTreasuryRunMechanism $m): bool => $m->opened_at === null)) {
                return __('Дверь заперта: откройте все четыре печати.');
            }

            $endsAt = now()->addSeconds((int) $run->tier->hall_seconds);
            $run->update(['phase' => TreasuryPhase::Hall, 'phase_ends_at' => $endsAt]);
            // Зал общий для всех карт и лежит в своём подземелье — сессия переезжает туда вместе с игроком.
            $run->session?->update(['expires_at' => $endsAt, 'dungeon_id' => (int) $hallDungeonId]);
            $this->hideChests($run, (int) $hallDungeonId, (int) $hallId);

            $from = (int) $user->location_id;
            $user->prev_location_id = $from;
            $user->location_id = (int) $hallId;
            $user->save();
            Cache::forget('who:users_on_location:'.$from);
            Cache::forget('who:users_on_location:'.$user->location_id);
            UserLocationChanged::dispatch((int) $user->id);

            return __('Вы вошли в Сокровищницу богов! Сундуки спрятаны по залу — ищите.');
        });
    }

    /**
     * Сундуки раскладываются по случайным клеткам зала, по несколько на клетку — как повезёт.
     * На клетку входа не кладём, если в зале есть другие клетки.
     */
    private function hideChests(GodTreasuryRun $run, int $hallDungeonId, int $entranceId): void
    {
        $cells = Location::query()->where('dungeon_id', $hallDungeonId)->orderBy('id')->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $spots = count($cells) > 1 ? array_values(array_diff($cells, [$entranceId])) : $cells;
        if ($spots === []) {
            $spots = [$entranceId];
        }
        for ($i = 0; $i < (int) $run->tier->chest_count; $i++) {
            $chest = Item::query()->create(['share_item_id' => (int) $run->tier->chest_share_item_id]);
            GodTreasuryChest::query()->create(['run_id' => $run->id, 'item_id' => $chest->id]);
            DB::table('item_on_locations')->insert([
                'item_id' => $chest->id,
                'location_id' => $spots[array_rand($spots)],
                'dungeon_session_id' => (int) $run->dungeon_session_id,
                'loot_owner_id' => (int) $run->user_id,
                'count' => 1,
                'interaction_type' => LocationItemInteractionType::OPEN_HERE->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
