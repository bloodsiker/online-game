<?php

declare(strict_types=1);

namespace App\Modules\Event\Application\Appearances;

use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceEvent;
use Carbon\CarbonInterface;

final class AppearanceSchedule
{
    public function plan(AppearanceEvent $event, CarbonInterface $from): void
    {
        $event->next_start_at = $event->auto_start_enabled
            ? $from->copy()->addMinutes(random_int((int) $event->repeat_min_minutes, (int) $event->repeat_max_minutes))
            : null;
        $event->auto_start_error = null;
        $event->save();
    }
}
