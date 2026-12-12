<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monster_on_locations', function (Blueprint $table): void {
            // Сколько раз босс уже воскресал (механика revive): счётчик живёт на спавне, а не на бое.
            $table->unsignedTinyInteger('revives_used')->default(0)->after('current_phase');
        });
    }

    public function down(): void
    {
        Schema::table('monster_on_locations', function (Blueprint $table): void {
            $table->dropColumn('revives_used');
        });
    }
};
