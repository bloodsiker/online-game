<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Services;

use App\Modules\Location\Domain\Traps\CrossingTrap;
use App\Modules\Location\Domain\Traps\TrapOutcome;
use App\Modules\Location\Domain\Traps\TrapType;
use App\Modules\Location\Domain\Traps\VeilTrap;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\User\Infrastructure\Persistence\Models\User;

final class TrapService
{
    /** Ключ `location_traps.type` => класс обработчика. Новый тип ловушки регистрируется здесь. */
    private const TYPES = [
        'crossing' => CrossingTrap::class,
        'veil' => VeilTrap::class,
    ];

    /** @return array<string, TrapType> ключ типа => обработчик (для админки) */
    public function types(): array
    {
        return array_map(static fn (string $class): TrapType => app($class), self::TYPES);
    }

    /**
     * Проверяет ловушки локации при выходе в направление ($direction — north|south|east|west).
     * Если у ловушки задан `to_location_id` (вектор «отсюда → туда»), она срабатывает только на переходе в эту локацию.
     */
    public function onLeave(User $user, int $locationId, string $direction, ?int $targetLocationId = null): TrapOutcome
    {
        $traps = LocationTrap::query()
            ->where('location_id', $locationId)
            ->where('is_active', true)
            ->where(static fn ($query) => $query->whereNull('direction')->orWhere('direction', $direction))
            ->get()
            ->filter(static function (LocationTrap $trap) use ($targetLocationId): bool {
                $to = (int) $trap->setting('to_location_id', 0);

                return $to === 0 || $to === $targetLocationId;
            });

        $messages = [];
        foreach ($traps as $trap) {
            $class = self::TYPES[$trap->type] ?? null;
            if ($class === null) {
                continue;
            }

            /** @var TrapType $handler */
            $handler = app($class);
            $outcome = $handler->resolve($user, $trap);
            $messages = [...$messages, ...$outcome->messages];

            if ($outcome->died) {
                return new TrapOutcome($messages, died: true);
            }
            if ($outcome->stopped) {
                return new TrapOutcome($messages, stopped: true, redirectLocationId: $outcome->redirectLocationId);
            }
        }

        return new TrapOutcome($messages);
    }
}
