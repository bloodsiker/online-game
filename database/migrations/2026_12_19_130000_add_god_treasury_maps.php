<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Несколько карт сокровищницы на каждую редкость руны: карта — отдельное подземелье со своей дверью,
 * четырьмя печатями и (необязательно) стартовой клеткой. Зал остаётся общим (god_treasury_settings.hall_location_id).
 * Время поиска ключей переезжает из общих настроек в редкость.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('god_treasury_maps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tier_id')->constrained('god_treasury_tiers')->cascadeOnDelete();
            $table->foreignId('dungeon_id')->unique()->constrained('dungeons')->cascadeOnDelete();
            $table->foreignId('door_location_id')->constrained('locations');
            // Пусто — игрок появляется на случайной клетке карты.
            $table->foreignId('start_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('god_treasury_mechanism_slots', function (Blueprint $table): void {
            $table->foreignId('map_id')->nullable()->after('id')->constrained('god_treasury_maps')->cascadeOnDelete();
        });
        Schema::table('god_treasury_runs', function (Blueprint $table): void {
            $table->foreignId('map_id')->nullable()->after('tier_id')->constrained('god_treasury_maps')->nullOnDelete();
        });
        Schema::table('god_treasury_tiers', function (Blueprint $table): void {
            $table->unsignedInteger('keys_phase_seconds')->default(900)->after('spark_cost');
        });

        $settings = DB::table('god_treasury_settings')->first();
        $baseSeconds = (int) ($settings->keys_phase_seconds ?? 900);
        $tierIds = DB::table('god_treasury_tiers')->orderBy('sort_order')->orderBy('id')->pluck('id');
        foreach ($tierIds as $index => $tierId) {
            DB::table('god_treasury_tiers')->where('id', $tierId)->update(['keys_phase_seconds' => $baseSeconds + 180 * $index]);
        }
        // Уже настроенная единственная карта становится картой самой младшей редкости.
        if ($settings !== null && $settings->dungeon_id !== null && $settings->door_location_id !== null && $tierIds->isNotEmpty()) {
            $mapId = DB::table('god_treasury_maps')->insertGetId([
                'tier_id' => $tierIds->first(),
                'dungeon_id' => $settings->dungeon_id,
                'door_location_id' => $settings->door_location_id,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('god_treasury_mechanism_slots')->whereNull('map_id')->update(['map_id' => $mapId]);
        }
        DB::table('god_treasury_mechanism_slots')->whereNull('map_id')->delete();

        Schema::table('god_treasury_settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('dungeon_id');
            $table->dropConstrainedForeignId('door_location_id');
            $table->dropColumn('keys_phase_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('god_treasury_settings', function (Blueprint $table): void {
            $table->foreignId('dungeon_id')->nullable()->after('id')->constrained('dungeons')->nullOnDelete();
            $table->foreignId('door_location_id')->nullable()->after('dungeon_id')->constrained('locations')->nullOnDelete();
            $table->unsignedInteger('keys_phase_seconds')->default(900);
        });
        $map = DB::table('god_treasury_maps')->orderBy('id')->first();
        if ($map !== null) {
            DB::table('god_treasury_settings')->update(['dungeon_id' => $map->dungeon_id, 'door_location_id' => $map->door_location_id]);
            DB::table('god_treasury_mechanism_slots')->where('map_id', '!=', $map->id)->delete();
        }
        Schema::table('god_treasury_tiers', fn (Blueprint $table) => $table->dropColumn('keys_phase_seconds'));
        Schema::table('god_treasury_runs', fn (Blueprint $table) => $table->dropConstrainedForeignId('map_id'));
        Schema::table('god_treasury_mechanism_slots', fn (Blueprint $table) => $table->dropConstrainedForeignId('map_id'));
        Schema::dropIfExists('god_treasury_maps');
    }
};
