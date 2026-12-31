<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\DTOs;

use Illuminate\Support\Collection;

/**
 * Блок «Требует реакции». $level: ok | warning | critical.
 */
final readonly class DashboardAlert
{
    /**
     * @param  Collection<int, string>  $details
     */
    public function __construct(
        public string $title,
        public int $count,
        public string $icon,
        public string $level,
        public Collection $details,
        public ?string $url = null,
        public ?string $emptyText = null,
    ) {}
}
