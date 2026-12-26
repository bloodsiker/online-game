<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Монстры на локации (`location_id = ? AND dungeon_session_id IS NULL`) выбирались через index_merge:
// MySQL пересекал индекс локации с индексом dungeon_session_id, где у почти всех ~14 тыс. строк NULL,
// и на каждый запрос читал почти всю таблицу (~9,5 тыс. строк вместо единиц).
return new class extends Migration
{
    private const INDEX = 'monster_on_locations_location_session_active_index';

    public function up(): void
    {
        if (Schema::hasIndex('monster_on_locations', self::INDEX)) {
            return;
        }

        Schema::table('monster_on_locations', function (Blueprint $table): void {
            $table->index(['location_id', 'dungeon_session_id', 'active'], self::INDEX);
        });
    }

    public function down(): void
    {
        if (! Schema::hasIndex('monster_on_locations', self::INDEX)) {
            return;
        }

        Schema::table('monster_on_locations', function (Blueprint $table): void {
            $table->dropIndex(self::INDEX);
        });
    }
};
