<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Scheduler;

use App\Modules\Scheduler\Application\Services\ScheduledTaskRegistry;
use App\Modules\Scheduler\Domain\Enums\ScheduledTaskFrequency;
use Carbon\CarbonImmutable;
use Tests\TestCase;

final class DatabaseBackupScheduleTest extends TestCase
{
    public function test_every_three_hours_runs_at_hours_divisible_by_three(): void
    {
        $frequency = ScheduledTaskFrequency::EVERY_THREE_HOURS;

        $this->assertSame('2026-12-20 03:00:00', $frequency->nextRunAt(CarbonImmutable::parse('2026-12-20 00:00:00'))->toDateTimeString());
        $this->assertSame('2026-12-20 18:00:00', $frequency->nextRunAt(CarbonImmutable::parse('2026-12-20 16:59:59'))->toDateTimeString());
        $this->assertSame('2026-12-21 00:00:00', $frequency->nextRunAt(CarbonImmutable::parse('2026-12-20 22:10:00'))->toDateTimeString());
    }

    public function test_database_backup_runs_every_three_hours_only(): void
    {
        $definition = app(ScheduledTaskRegistry::class)->find(ScheduledTaskRegistry::DATABASE_BACKUP);

        $this->assertSame(ScheduledTaskFrequency::EVERY_THREE_HOURS, $definition->defaultFrequency);
        $this->assertTrue($definition->allows(ScheduledTaskFrequency::EVERY_THREE_HOURS));
        $this->assertFalse($definition->allows(ScheduledTaskFrequency::HOURLY));
    }

    public function test_disabled_backup_does_not_dump(): void
    {
        config()->set('database-backup.enabled', false);
        config()->set('database-backup.mysqldump_binary', '/nonexistent/mysqldump');

        $output = app(ScheduledTaskRegistry::class)->execute(ScheduledTaskRegistry::DATABASE_BACKUP);

        $this->assertStringContainsString('выключено', $output);
    }
}
