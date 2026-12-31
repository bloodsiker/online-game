<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\DTOs;

final readonly class DashboardTile
{
    public function __construct(
        public string $label,
        public string $value,
        public string $icon,
        public ?string $hint = null,
        public ?string $url = null,
        public string $tone = 'accent',
    ) {}
}
