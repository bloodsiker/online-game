<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\DTOs;

use Illuminate\Support\Collection;

final readonly class DashboardAuction
{
    /**
     * @param  Collection<int, array{item: string, count: int, price: int, ago: string}>  $topDeals
     */
    public function __construct(
        public int $activeLots,
        public int $turnover,
        public int $deals,
        public Collection $topDeals,
    ) {}
}
