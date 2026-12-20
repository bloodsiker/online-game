<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\Services;

use App\Modules\GodTreasury\Application\DTOs\GodTreasuryPanelDTO;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRun;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRunMechanism;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class GodTreasuryPanel
{
    public function __construct(private GodTreasuryKeyGuard $keys) {}

    public function forUser(User $user): ?GodTreasuryPanelDTO
    {
        $run = GodTreasuryRun::query()
            ->with(['mechanisms.slot', 'chests', 'map', 'tier'])
            ->where('user_id', $user->id)
            ->whereNotNull('dungeon_session_id')
            ->first();
        if ($run === null || $run->phase_ends_at === null) {
            return null;
        }

        $locationId = (int) $user->location_id;
        $mechanisms = $run->mechanisms->map(static fn (GodTreasuryRunMechanism $m): array => [
            'name' => (string) $m->slot?->displayName(),
            'opened' => $m->opened_at !== null,
            'here' => (int) $m->slot?->location_id === $locationId,
        ])->values()->all();
        $here = collect($mechanisms)->firstWhere('here', true);

        return new GodTreasuryPanelDTO(
            phase: $run->phase->value,
            endsAt: $run->phase_ends_at->timestamp,
            heldKeyName: $this->keys->heldKey($user)?->item?->itemInfo?->name,
            mechanisms: $mechanisms,
            sealHere: $here === null ? null : ['name' => $here['name'], 'opened' => $here['opened']],
            onDoor: $run->map !== null && $locationId === (int) $run->map->door_location_id,
            doorOpen: collect($mechanisms)->every(static fn (array $m): bool => $m['opened']),
            chestsLeft: $run->chests->count(),
            chestsTotal: (int) ($run->tier?->chest_count ?? $run->chests->count()),
            chestsHere: $run->chests->isEmpty() ? 0 : DB::table('item_on_locations')
                ->whereIn('item_id', $run->chests->pluck('item_id'))
                ->where('location_id', $locationId)
                ->count(),
            mechanismUrl: route('god-treasury.mechanism'),
            hallUrl: route('god-treasury.hall'),
            exitUrl: route('dungeon.exit'),
            locationUrl: route('location'),
            lootUrl: route('take_items'),
        );
    }
}
