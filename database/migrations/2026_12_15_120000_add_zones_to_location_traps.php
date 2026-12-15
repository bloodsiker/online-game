<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ловушка становится шаблоном (тип, тексты, урон), а «где стоит» уходит в отдельные таблицы:
 * - location_trap_points — точки: локация + направление/переход (mode=points) или список локаций зоны;
 * - location_trap_hotspots — текущие блуждающие очаги (mode=rotating), их меняет планировщик.
 * Существующие ловушки переносятся 1:1 — каждая получает одну точку со своей локацией и направлением.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('location_traps', function (Blueprint $table): void {
            // points — на переходах (как раньше); chance — шанс при входе в любую локацию зоны; rotating — блуждающие очаги.
            $table->string('mode', 16)->default('points')->after('type');
            $table->foreignId('map_id')->nullable()->after('mode')->constrained('maps')->nullOnDelete();
            $table->unsignedTinyInteger('trigger_chance')->default(100)->after('map_id');
            $table->unsignedSmallInteger('active_count')->default(0)->after('trigger_chance');
            $table->unsignedInteger('rotate_minutes')->default(0)->after('active_count');
            $table->timestamp('next_rotate_at')->nullable()->after('rotate_minutes');
            $table->json('excluded_location_ids')->nullable()->after('next_rotate_at');
        });

        Schema::create('location_trap_points', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('location_trap_id')->constrained('location_traps')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            // north|south|east|west — только для mode=points; NULL — при любом выходе.
            $table->string('direction', 8)->nullable();
            // Только переход «эта локация → указанная».
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->timestamps();

            $table->index(['location_id', 'location_trap_id']);
        });

        Schema::create('location_trap_hotspots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('location_trap_id')->constrained('location_traps')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->timestamp('expires_at');

            $table->unique(['location_trap_id', 'location_id']);
            $table->index(['location_id', 'expires_at']);
        });

        $now = now();
        foreach (DB::table('location_traps')->orderBy('id')->get() as $trap) {
            $config = json_decode((string) $trap->config, true) ?: [];
            $to = (int) ($config['to_location_id'] ?? 0);
            DB::table('location_trap_points')->insert([
                'location_trap_id' => $trap->id,
                'location_id' => $trap->location_id,
                'direction' => $trap->direction,
                'to_location_id' => $to > 0 ? $to : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('location_traps', function (Blueprint $table): void {
            $table->dropForeign(['location_id']);
            $table->dropIndex(['location_id', 'is_active']);
            $table->dropColumn(['location_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::table('location_traps', function (Blueprint $table): void {
            $table->foreignId('location_id')->nullable()->after('id')->constrained('locations')->cascadeOnDelete();
            $table->string('direction', 8)->nullable()->after('location_id');
            $table->index(['location_id', 'is_active']);
        });

        foreach (DB::table('location_trap_points')->orderBy('id')->get()->groupBy('location_trap_id') as $trapId => $points) {
            $point = $points->first();
            DB::table('location_traps')->where('id', $trapId)->update(['location_id' => $point->location_id, 'direction' => $point->direction]);
        }
        // Зональные ловушки без точек в старой схеме не выразить.
        DB::table('location_traps')->whereNull('location_id')->delete();

        Schema::dropIfExists('location_trap_hotspots');
        Schema::dropIfExists('location_trap_points');

        Schema::table('location_traps', function (Blueprint $table): void {
            $table->dropForeign(['map_id']);
            $table->dropColumn(['mode', 'map_id', 'trigger_chance', 'active_count', 'rotate_minutes', 'next_rotate_at', 'excluded_location_ids']);
        });
    }
};
