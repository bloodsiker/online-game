<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->wellBosses()->update(['mute_defeat_announcement' => true]);
    }

    public function down(): void
    {
        $this->wellBosses()->update(['mute_defeat_announcement' => false]);
    }

    private function wellBosses(): Builder
    {
        return DB::table('monsters')->where('is_boss', true)
            ->whereIn('id', DB::table('dungeon_wave_pools as pool')
                ->join('dungeons as dungeon', 'dungeon.id', '=', 'pool.dungeon_id')
                ->where('dungeon.name->ru', 'Бездонный Колодец')
                ->where('pool.is_boss', true)
                ->select('pool.monster_id'));
    }
};
