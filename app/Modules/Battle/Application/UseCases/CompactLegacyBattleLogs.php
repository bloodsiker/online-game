<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\UseCases;

use App\Modules\Battle\Application\Services\LegacyBattleLogConverter;
use Illuminate\Support\Facades\DB;

/**
 * Переписывает уже сохранённые логи боёв из формата v1 в компактный v2 — батчами по id, без долгих блокировок.
 * Повторный запуск безопасен: записи без старых маркеров пропускаются.
 */
final class CompactLegacyBattleLogs
{
    public const TABLES = ['battle_round_hits', 'battle_rounds'];

    private const BATCH = 500;

    public function __construct(private readonly LegacyBattleLogConverter $converter) {}

    /**
     * @param  callable(string, int, int): void|null  $progress  (table, lastId, converted)
     * @return array<string, array{rows: int, before: int, after: int}>
     */
    public function execute(bool $dryRun = false, ?callable $progress = null): array
    {
        $stats = [];
        foreach (self::TABLES as $table) {
            $stats[$table] = $this->compactTable(table: $table, dryRun: $dryRun, progress: $progress);
        }

        return $stats;
    }

    /** @return array{rows: int, before: int, after: int} */
    private function compactTable(string $table, bool $dryRun, ?callable $progress): array
    {
        $stats = ['rows' => 0, 'before' => 0, 'after' => 0];
        $lastId = 0;

        while (true) {
            $rows = DB::table($table)
                ->select(['id', 'action'])
                ->where('id', '>', $lastId)
                ->orderBy('id')
                ->limit(self::BATCH)
                ->get();

            if ($rows->isEmpty()) {
                break;
            }

            foreach ($rows as $row) {
                $lastId = (int) $row->id;
                $old = (string) $row->action;
                if (! str_contains($old, '<!--battle-')) {
                    continue;
                }

                $new = $this->converter->convert($old);
                if ($new === $old) {
                    continue;
                }

                $stats['rows']++;
                $stats['before'] += strlen($old);
                $stats['after'] += strlen($new);

                if (! $dryRun) {
                    DB::table($table)->where('id', $row->id)->update(['action' => $new]);
                }
            }

            if ($progress !== null) {
                $progress($table, $lastId, $stats['rows']);
            }
        }

        return $stats;
    }
}
