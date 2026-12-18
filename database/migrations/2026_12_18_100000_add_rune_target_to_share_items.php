<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Куда вставляется руна: equipment — оружие и щиты (как раньше), bag — сумки («Руна вместимости»). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('share_items', function (Blueprint $table): void {
            $table->string('rune_target', 16)->default('equipment')->after('rune_stat_pool');
        });
    }

    public function down(): void
    {
        Schema::table('share_items', function (Blueprint $table): void {
            $table->dropColumn('rune_target');
        });
    }
};
