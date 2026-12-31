<?php

declare(strict_types=1);

namespace App\Modules\Battle\Presentation\Console;

use App\Modules\Battle\Application\UseCases\CompactLegacyBattleLogs;
use Illuminate\Console\Command;

/** Разовая конвертация старых логов боёв в компактный формат. После неё место на диске вернёт OPTIMIZE TABLE. */
final class CompactBattleLogsCommand extends Command
{
    protected $signature = 'battle:compact-logs {--dry-run : Только посчитать, ничего не записывать}';

    protected $description = 'Convert stored battle logs from the legacy base64 format to the compact one';

    public function handle(CompactLegacyBattleLogs $compact): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $stats = $compact->execute(
            dryRun: $dryRun,
            progress: fn (string $table, int $lastId, int $converted) => $this->output->write("\r{$table}: id {$lastId}, переписано {$converted}   "),
        );
        $this->newLine();

        $this->table(['Таблица', 'Записей', 'Было, МБ', 'Стало, МБ'], collect($stats)->map(fn (array $row, string $table): array => [
            $table,
            $row['rows'],
            round($row['before'] / 1048576, 1),
            round($row['after'] / 1048576, 1),
        ])->values()->all());

        if ($dryRun) {
            $this->warn('Dry run — база не изменена.');
        }

        return self::SUCCESS;
    }
}
