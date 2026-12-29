<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Регенерация в процентах от HP лечит дробную величину за тик (187 HP × 30% / 120 тиков = 0,47).
 * В целочисленной колонке это округлялось до 0 — заклинание не лечило; хвосты копит tick_remainder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('player_active_effects', function (Blueprint $table): void {
            $table->decimal('current_value', 14, 6)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('player_active_effects', function (Blueprint $table): void {
            $table->integer('current_value')->nullable()->change();
        });
    }
};
