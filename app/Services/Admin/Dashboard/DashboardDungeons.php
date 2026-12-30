<?php

declare(strict_types=1);

namespace App\Services\Admin\Dashboard;

use Illuminate\Support\Collection;

final readonly class DashboardDungeons
{
    /**
     * @param  Collection<int, array{dungeon: string, player: string, wave: int, group: bool}>  $records
     */
    public function __construct(
        public int $active,
        public int $finished,
        public int $failed,
        public int $clanBossActive,
        public Collection $records,
    ) {}
}
