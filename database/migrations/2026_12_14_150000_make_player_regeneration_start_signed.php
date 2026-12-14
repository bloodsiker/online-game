<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Старт регенерации теперь сдвигается при каждом изменении HP/MP (удар, каст) без сброса точки отсчёта,
 * поэтому может уходить в минус: «значение сейчас» = старт + восстановлено с точки отсчёта.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table): void {
            $table->integer('regen_hp_start')->nullable()->change();
            $table->integer('regen_mp_start')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Отрицательный старт в беззнаковую колонку не влезет — сбрасываем отсчёт, regenerate() начнёт его заново.
        DB::table('players')->where('regen_hp_start', '<', 0)->orWhere('regen_mp_start', '<', 0)
            ->update(['last_regen_at' => null, 'regen_hp_start' => null, 'regen_mp_start' => null]);

        Schema::table('players', function (Blueprint $table): void {
            $table->unsignedInteger('regen_hp_start')->nullable()->change();
            $table->unsignedInteger('regen_mp_start')->nullable()->change();
        });
    }
};
