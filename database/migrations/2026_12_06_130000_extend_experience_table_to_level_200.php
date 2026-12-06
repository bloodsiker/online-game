<?php

declare(strict_types=1);

use App\Modules\Player\Domain\Services\ExperienceCurve;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Потолок уровня 100 → 200: дописываем только строки 101-200 (эндгейм-плато ExperienceCurve).
 * Уровни 1-100 не трогаем — игроки качаются по ним.
 */
return new class extends Migration
{
    public function up(): void
    {
        $existing = DB::table('experiences')->pluck('lvl')->map(fn ($lvl): int => (int) $lvl)->all();
        $now = now();
        $rows = [];

        foreach (ExperienceCurve::table(ExperienceCurve::MAX_LEVEL) as $lvl => $row) {
            if ($lvl <= 100 || in_array($lvl, $existing, true)) {
                continue;
            }
            $rows[] = ['lvl' => $lvl, 'exp' => $row['exp'], 'exp_diff' => $row['exp_diff'], 'created_at' => $now, 'updated_at' => $now];
        }

        if ($rows !== []) {
            DB::table('experiences')->insert($rows);
        }
    }

    public function down(): void
    {
        DB::table('experiences')->where('lvl', '>', 100)->delete();
    }
};
