<?php

declare(strict_types=1);

namespace App\Modules\Battle\Presentation\Console;

use App\Modules\Battle\Application\UseCases\TickMonsterDots;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Долгоживущий процесс: раз в game.monster_dot_tick_seconds снимает тики DoT с монстров активных боёв.
 * Через --max-time выходит сам (как queue:work), docker перезапускает — так не копится память.
 */
final class TickMonsterDotsCommand extends Command
{
    protected $signature = 'battle:tick-monster-dots
        {--once : Один проход и выход}
        {--max-time=3600 : Через сколько секунд завершиться}';

    protected $description = 'Real-time DoT ticks (poison, bleed, burn) on monsters in active battles';

    private bool $shouldStop = false;

    public function handle(TickMonsterDots $ticker): int
    {
        $interval = max(1, (int) config('game.monster_dot_tick_seconds', 2));
        $logEvery = max($interval, (int) config('game.monster_dot_log_seconds', 10));
        $deadline = microtime(true) + max(60, (int) $this->option('max-time'));

        if (extension_loaded('pcntl')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, fn () => $this->shouldStop = true);
            pcntl_signal(SIGINT, fn () => $this->shouldStop = true);
        }

        do {
            $startedAt = microtime(true);
            try {
                $processed = $ticker->execute(now(), $logEvery);
                if ($this->option('once') || $this->output->isVerbose()) {
                    $this->line(sprintf('[%s] monsters ticked: %d', now()->format('H:i:s'), $processed));
                }
            } catch (\Throwable $exception) {
                report($exception);
                // Обрыв соединения с БД (рестарт mysql) — переподключимся на следующем проходе.
                DB::disconnect();
            }

            if ($this->option('once')) {
                break;
            }

            $sleep = $interval - (microtime(true) - $startedAt);
            if ($sleep > 0 && ! $this->shouldStop) {
                usleep((int) ($sleep * 1_000_000));
            }
        } while (! $this->shouldStop && microtime(true) < $deadline);

        return self::SUCCESS;
    }
}
