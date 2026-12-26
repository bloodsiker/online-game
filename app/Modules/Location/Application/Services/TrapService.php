<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Services;

use App\Modules\Location\Application\Traps\CrossingTrap;
use App\Modules\Location\Application\Traps\PoisonWaterTrap;
use App\Modules\Location\Application\Traps\QuagmireTrap;
use App\Modules\Location\Application\Traps\TrapOutcome;
use App\Modules\Location\Application\Traps\TrapText;
use App\Modules\Location\Application\Traps\TrapType;
use App\Modules\Location\Application\Traps\VeilTrap;
use App\Modules\Location\Domain\Enums\TrapPlacementMode;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrapHotspot;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrapPoint;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;

final class TrapService
{
    /** Ключ `location_traps.type` => класс обработчика. Новый тип ловушки регистрируется здесь. */
    private const TYPES = [
        'crossing' => CrossingTrap::class,
        'veil' => VeilTrap::class,
        'poison_water' => PoisonWaterTrap::class,
        'quagmire' => QuagmireTrap::class,
    ];

    /** @return array<string, TrapType> ключ типа => обработчик (для админки) */
    public function types(): array
    {
        return array_map(static fn (string $class): TrapType => app($class), self::TYPES);
    }

    public function handler(string $type): ?TrapType
    {
        $class = self::TYPES[$type] ?? null;

        return $class === null ? null : app($class);
    }

    /**
     * Ловушки на переходах (mode=points) при выходе в направление ($direction — north|south|east|west).
     * Если у точки задан `to_location_id`, она срабатывает только на переходе в эту локацию.
     */
    public function onLeave(User $user, int $locationId, string $direction, ?int $targetLocationId = null): TrapOutcome
    {
        $points = LocationTrapPoint::query()
            ->with('trap')
            ->where('location_id', $locationId)
            ->where(static fn ($query) => $query->whereNull('direction')->orWhere('direction', $direction))
            ->orderBy('id')
            ->get()
            ->filter(static fn (LocationTrapPoint $point): bool => $point->trap !== null
                && $point->trap->is_active
                && $point->trap->mode === TrapPlacementMode::POINTS
                && ($point->to_location_id === null || (int) $point->to_location_id === $targetLocationId));

        $triggered = $points->map(static fn (LocationTrapPoint $point): LocationTrap => $point->trap->forLocation(
            $locationId,
            $point->to_location_id !== null ? ['to_location_id' => (int) $point->to_location_id] : [],
        ));

        return $this->resolveAll($user, $triggered, allowStop: true);
    }

    /**
     * Зональные ловушки при входе в локацию: mode=chance — бросок шанса, если локация в зоне;
     * mode=rotating — только если здесь сейчас очаг (и тоже бросок шанса). Ловушки не умеют «не пускать» при входе.
     */
    public function onEnter(User $user, Location $location): TrapOutcome
    {
        $triggered = $this->zoneTrapsAt($location)
            ->filter(fn (LocationTrap $trap): bool => $this->handler($trap->type)?->supportsZones() === true
                && random_int(1, 100) <= max(0, min(100, (int) $trap->trigger_chance)))
            ->map(static fn (LocationTrap $trap): LocationTrap => $trap->forLocation((int) $location->id));

        return $this->resolveAll($user, $triggered, allowStop: false);
    }

    /**
     * Предупреждения (config.warning / warning_uk) ловушек, действующих на локации, — выводятся красным под описанием.
     *
     * @return list<string>
     */
    public function warnings(Location $location): array
    {
        $pointTraps = LocationTrapPoint::query()
            ->with('trap')
            ->where('location_id', $location->id)
            ->get()
            ->pluck('trap')
            ->filter(static fn (?LocationTrap $trap): bool => $trap !== null && $trap->is_active && $trap->mode === TrapPlacementMode::POINTS);

        return $pointTraps->concat($this->zoneTrapsAt($location))
            ->map(static fn (LocationTrap $trap): string => TrapText::warning($trap))
            ->filter(static fn (string $text): bool => $text !== '')
            ->unique()
            ->values()
            ->all();
    }

    /** Активные зональные ловушки, которые действуют на этой локации прямо сейчас. @return Collection<int, LocationTrap> */
    private function zoneTrapsAt(Location $location): Collection
    {
        $traps = LocationTrap::query()
            ->where('is_active', true)
            ->whereIn('mode', [TrapPlacementMode::CHANCE->value, TrapPlacementMode::ROTATING->value])
            ->orderBy('id')
            ->get();
        if ($traps->isEmpty()) {
            return collect();
        }

        $ids = $traps->modelKeys();
        $listed = LocationTrapPoint::query()->whereIn('location_trap_id', $ids)->where('location_id', $location->id)
            ->pluck('location_trap_id')->map(static fn ($id): int => (int) $id)->flip();
        $hot = LocationTrapHotspot::query()->whereIn('location_trap_id', $ids)->where('location_id', $location->id)
            ->where('expires_at', '>', now())
            ->pluck('location_trap_id')->map(static fn ($id): int => (int) $id)->flip();

        return $traps->filter(static function (LocationTrap $trap) use ($location, $listed, $hot): bool {
            if (in_array((int) $location->id, $trap->excludedLocationIds(), true)) {
                return false;
            }
            $inZone = $trap->map_id !== null
                ? (int) $trap->map_id === (int) $location->map_id && $location->dungeon_id === null
                : $listed->has((int) $trap->id);

            return $inZone && ($trap->mode !== TrapPlacementMode::ROTATING || $hot->has((int) $trap->id));
        })->values();
    }

    /** @param Collection<int, LocationTrap> $traps */
    private function resolveAll(User $user, Collection $traps, bool $allowStop): TrapOutcome
    {
        $messages = [];
        foreach ($traps as $trap) {
            $handler = $this->handler($trap->type);
            if ($handler === null) {
                continue;
            }

            $outcome = $handler->resolve($user, $trap);
            $messages = [...$messages, ...$outcome->messages];

            if ($outcome->died) {
                return new TrapOutcome($messages, died: true);
            }
            if ($allowStop && $outcome->stopped) {
                return new TrapOutcome($messages, stopped: true, redirectLocationId: $outcome->redirectLocationId);
            }
        }

        return new TrapOutcome($messages);
    }
}
