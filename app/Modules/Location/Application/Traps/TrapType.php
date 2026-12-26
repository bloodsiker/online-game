<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Traps;

use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/**
 * Тип ловушки. Новый тип — новый класс + строка в TrapService::TYPES;
 * параметры конкретной ловушки лежат в location_traps.config.
 */
interface TrapType
{
    /** Название типа для админки. */
    public function label(): string;

    /**
     * Описание полей config для формы админки.
     * Каждое поле: key, label, kind (number|effect|text), default, hint (необязательно), step (для number).
     *
     * @return list<array<string, mixed>>
     */
    public function configFields(): array;

    /** Можно ли ставить ловушку зоной (шанс при входе / блуждающие очаги), а не только на переходы. */
    public function supportsZones(): bool;

    public function resolve(User $user, LocationTrap $trap): TrapOutcome;
}
