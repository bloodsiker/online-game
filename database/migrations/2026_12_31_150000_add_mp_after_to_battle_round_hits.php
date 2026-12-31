<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Мана игрока после хода — для полосы маны в логе боя (у монстров маны нет, там NULL). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('battle_round_hits', function (Blueprint $table): void {
            $table->unsignedInteger('mp_after')->nullable()->after('hp_after');
        });
    }

    public function down(): void
    {
        Schema::table('battle_round_hits', function (Blueprint $table): void {
            $table->dropColumn('mp_after');
        });
    }
};
