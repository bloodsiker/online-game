<?php

declare(strict_types=1);

namespace App\Modules\Scheduler\Application\Services;

use App\Modules\Scheduler\Infrastructure\Persistence\Models\ScheduledTaskSetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Состояние последнего запуска задачи живёт в кеше (Redis), а не в MySQL:
 * задачи раз в 5 секунд и раз в минуту иначе дают ~130 записей в минуту с ожиданием сброса на диск.
 */
class ScheduledTaskStatusStore
{
    private const TTL_SECONDS = 30 * 86400;

    public function markRunning(string $key, CarbonInterface $startedAt): void
    {
        $this->put($key, [
            'status' => 'running',
            'started_at' => $startedAt->toIso8601String(),
            'finished_at' => null,
            'duration_ms' => null,
            'error' => null,
        ]);
    }

    public function markFinished(string $key, string $status, CarbonInterface $startedAt, CarbonInterface $finishedAt, int $durationMs, ?string $error): void
    {
        $this->put($key, [
            'status' => $status,
            'started_at' => $startedAt->toIso8601String(),
            'finished_at' => $finishedAt->toIso8601String(),
            'duration_ms' => $durationMs,
            'error' => $error,
        ]);
    }

    /** Подставляет состояние из кеша в настройку для отображения (без сохранения в БД). */
    public function applyTo(ScheduledTaskSetting $setting): ScheduledTaskSetting
    {
        $state = Cache::get($this->cacheKey($setting->task_key));
        if (! is_array($state)) {
            return $setting;
        }

        $setting->last_status = $state['status'] ?? null;
        $setting->last_started_at = $this->date($state['started_at'] ?? null);
        $setting->last_finished_at = $this->date($state['finished_at'] ?? null);
        $setting->last_duration_ms = $state['duration_ms'] ?? null;
        $setting->last_error = $state['error'] ?? null;

        return $setting;
    }

    /** @param array<string, string|int|null> $state */
    private function put(string $key, array $state): void
    {
        Cache::put($this->cacheKey($key), $state, self::TTL_SECONDS);
    }

    private function date(?string $value): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::parse($value);
    }

    private function cacheKey(string $key): string
    {
        return 'scheduled-task:status:'.$key;
    }
}
