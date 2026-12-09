<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const BRACKETS = [
        500 => 1_000,
        1_000 => 1_500,
        1_500 => 2_000,
        2_000 => 2_500,
        2_500 => 3_000,
    ];

    public function up(): void
    {
        foreach (self::BRACKETS as $min => $max) {
            $this->relics($max)->where('min_reputation', $min)->update(['min_reputation' => 0]);
        }
    }

    public function down(): void
    {
        foreach (self::BRACKETS as $min => $max) {
            $this->relics($max)->where('min_reputation', 0)->update(['min_reputation' => $min]);
        }
    }

    private function relics(int $max): Builder
    {
        return DB::table('reputation_exchanges')
            ->whereIn('reputation_id', DB::table('reputations')
                ->where('name->ru', 'Искатели реликтов')
                ->select('id'))
            ->where('max_reputation', $max);
    }
};
