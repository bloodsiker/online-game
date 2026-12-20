<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Сундуки зала теперь лежат на случайных клетках карты зала и открываются сразу, как сундуки в городе.
 * Время открытия сундука больше не нужно. У каждой редкости может быть свой зал (пусто — общий из настроек).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('god_treasury_tiers', fn (Blueprint $table) => $table->dropColumn('chest_open_seconds'));
        Schema::table('god_treasury_tiers', function (Blueprint $table): void {
            $table->foreignId('hall_location_id')->nullable()->after('chest_share_item_id')->constrained('locations')->nullOnDelete();
        });
        Schema::table('god_treasury_chests', fn (Blueprint $table) => $table->dropColumn('opening_completes_at'));
    }

    public function down(): void
    {
        Schema::table('god_treasury_tiers', fn (Blueprint $table) => $table->dropConstrainedForeignId('hall_location_id'));
        Schema::table('god_treasury_tiers', fn (Blueprint $table) => $table->unsignedSmallInteger('chest_open_seconds')->default(12)->after('chest_count'));
        Schema::table('god_treasury_chests', fn (Blueprint $table) => $table->timestamp('opening_completes_at')->nullable());
    }
};
