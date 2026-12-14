<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Services;

final class ItemUpgradeFrame
{
    public static function forLevel(int $level): ?string
    {
        return match (true) {
            $level >= 25 => 'orange',
            $level >= 20 => 'red',
            $level >= 15 => 'purple',
            $level >= 10 => 'blue',
            $level >= 5 => 'green',
            default => null,
        };
    }
}
