<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Application\DTOs;

use Illuminate\Support\Collection;

/**
 * Один ряд данных для столбчатого графика.
 */
final readonly class DashboardSeries
{
    /**
     * @param  Collection<int, array{label: string, tip: string, value: float}>  $points
     */
    public function __construct(
        public string $title,
        public string $total,
        public Collection $points,
        public string $unit = '',
    ) {}

    public function max(): float
    {
        return max(1.0, (float) $this->points->max('value'));
    }
}
