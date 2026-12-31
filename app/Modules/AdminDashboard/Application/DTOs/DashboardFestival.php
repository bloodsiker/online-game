<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\DTOs;

use Illuminate\Support\Collection;

/**
 * Фестиваль: очки сторон считаются по сданным игроками (festival_participants),
 * т.к. festivals.light_points/dark_points заполняются только при подведении итогов.
 */
final readonly class DashboardFestival
{
    /**
     * @param  Collection<int, array{name: string, points: int}>  $topLight
     * @param  Collection<int, array{name: string, points: int}>  $topDark
     */
    public function __construct(
        public int $id,
        public string $stage,
        public bool $isActive,
        public string $deadline,
        public int $lightPoints,
        public int $darkPoints,
        public int $lightPlayers,
        public int $darkPlayers,
        public Collection $topLight,
        public Collection $topDark,
        public ?string $winner = null,
    ) {}

    public function totalPoints(): int
    {
        return $this->lightPoints + $this->darkPoints;
    }

    public function lightShare(): int
    {
        return $this->totalPoints() > 0 ? (int) round($this->lightPoints / $this->totalPoints() * 100) : 50;
    }
}
