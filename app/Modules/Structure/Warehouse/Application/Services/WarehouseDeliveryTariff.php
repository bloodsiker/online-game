<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Application\Services;

final class WarehouseDeliveryTariff
{
    private const OPTIONS = [
        1 => ['timePermille' => 1000, 'feePermille' => 1000],
        2 => ['timePermille' => 750, 'feePermille' => 1500],
        3 => ['timePermille' => 500, 'feePermille' => 2000],
        4 => ['timePermille' => 250, 'feePermille' => 3000],
        5 => ['timePermille' => 100, 'feePermille' => 5000],
    ];

    public static function options(int $baseDurationSeconds): array
    {
        return array_map(static fn (int $level, array $option): array => [
            'level' => $level,
            'durationSeconds' => max(60, (int) ceil($baseDurationSeconds * $option['timePermille'] / 1000)),
            'feePermille' => $option['feePermille'],
        ], array_keys(self::OPTIONS), array_values(self::OPTIONS));
    }

    public static function forLevel(int $level): array
    {
        return self::OPTIONS[$level] ?? self::OPTIONS[1];
    }

    public static function price(int $baseFee, int $level): int
    {
        $feePermille = self::forLevel($level)['feePermille'];

        return intdiv($baseFee * $feePermille + 999, 1000);
    }

    public static function duration(int $baseDurationSeconds, int $level): int
    {
        $timePermille = self::forLevel($level)['timePermille'];

        return max(60, (int) ceil($baseDurationSeconds * $timePermille / 1000));
    }
}
