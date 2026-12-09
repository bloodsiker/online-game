<?php

declare(strict_types=1);

namespace App\Modules\Scheduler\Application\UseCases;

use App\Modules\Scheduler\Infrastructure\Persistence\Models\ScheduledTaskRun;
use Carbon\CarbonInterface;

/** Удаляет историю запусков планировщика старше срока хранения (пачками, чтобы не держать блокировку). */
final class PruneScheduledTaskRuns
{
    private const BATCH = 5000;

    public function execute(CarbonInterface $now, int $retentionDays): int
    {
        $cutoff = $now->copy()->subDays(max(1, $retentionDays));
        $deleted = 0;

        do {
            $count = ScheduledTaskRun::query()->where('started_at', '<', $cutoff)->limit(self::BATCH)->delete();
            $deleted += $count;
        } while ($count === self::BATCH);

        return $deleted;
    }
}
