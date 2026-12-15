<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Services;

use App\Modules\Location\Domain\Enums\TrapPlacementMode;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrapHotspot;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Блуждающие очаги (mode=rotating): раз в `rotate_minutes` выбирает `active_count` случайных локаций зоны,
 * на которых ловушка действует до следующей смены. Зона — вся карта (map_id) или список точек, минус исключения.
 */
final class TrapHotspotRotator
{
    /** Запас к сроку очага, чтобы между сменами (планировщик раз в минуту) не было «пустой» минуты. */
    private const GRACE_MINUTES = 2;

    /** @return int сколько ловушек сменили очаги */
    public function tick(Carbon $now): int
    {
        $rotated = 0;

        LocationTrap::query()
            ->where('is_active', true)
            ->where('mode', TrapPlacementMode::ROTATING->value)
            ->where(static fn ($query) => $query->whereNull('next_rotate_at')->orWhere('next_rotate_at', '<=', $now))
            ->get()
            ->each(function (LocationTrap $trap) use ($now, &$rotated): void {
                $this->rotate($trap, $now);
                $rotated++;
            });

        // Очаги выключенных или переведённых в другой режим ловушек больше не нужны.
        LocationTrapHotspot::query()
            ->where(static fn ($query) => $query->where('expires_at', '<=', $now)
                ->orWhereIn('location_trap_id', LocationTrap::query()
                    ->where('is_active', false)
                    ->orWhere('mode', '!=', TrapPlacementMode::ROTATING->value)
                    ->select('id')))
            ->delete();

        return $rotated;
    }

    /** @return list<int> локации новых очагов */
    public function rotate(LocationTrap $trap, ?Carbon $now = null): array
    {
        $now ??= now();
        $minutes = max(1, (int) $trap->rotate_minutes);
        $picked = collect($this->pool($trap))->shuffle()->take(max(0, (int) $trap->active_count))->values()->all();

        DB::transaction(function () use ($trap, $now, $minutes, $picked): void {
            LocationTrapHotspot::query()->where('location_trap_id', $trap->id)->delete();
            $expiresAt = $now->copy()->addMinutes($minutes + self::GRACE_MINUTES);
            LocationTrapHotspot::query()->insert(array_map(static fn (int $locationId): array => [
                'location_trap_id' => $trap->id,
                'location_id' => $locationId,
                'expires_at' => $expiresAt,
            ], $picked));

            $trap->next_rotate_at = $now->copy()->addMinutes($minutes);
            $trap->saveQuietly();
        });

        return $picked;
    }

    /** Локации зоны, где может появиться очаг. @return list<int> */
    public function pool(LocationTrap $trap): array
    {
        $ids = $trap->map_id !== null
            ? Location::query()->where('map_id', $trap->map_id)->whereNull('dungeon_id')->where('is_locked', false)->pluck('id')
            : $trap->points()->pluck('location_id');

        return array_values(array_diff(
            array_unique(array_map('intval', $ids->all())),
            $trap->excludedLocationIds(),
        ));
    }
}
