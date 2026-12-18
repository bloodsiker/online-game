<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clans', function (Blueprint $table): void {
            // Уровень 1 — базовое хранилище, есть у каждого клана; строятся уровни со 2-го.
            $table->unsignedSmallInteger('warehouse_level')->default(1)->after('warehouse_capacity');
        });

        // Уровни постройки кланового хранилища (со 2-го): вместимость после постройки, монеты и предметы, которые нужно сдать.
        Schema::create('clan_warehouse_levels', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('level')->unique();
            $table->unsignedInteger('capacity');
            $table->unsignedBigInteger('money')->default(0);
            $table->timestamps();
        });

        Schema::create('clan_warehouse_level_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clan_warehouse_level_id')->constrained('clan_warehouse_levels')->cascadeOnDelete();
            $table->unsignedBigInteger('share_item_id');
            $table->unsignedInteger('count');
            $table->timestamps();
            $table->unique(['clan_warehouse_level_id', 'share_item_id'], 'clan_wh_level_items_unique');
        });

        // Вклад игроков в постройку уровня: share_item_id = 0 — монеты.
        Schema::create('clan_warehouse_contributions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clan_id')->constrained('clans')->cascadeOnDelete();
            $table->unsignedSmallInteger('level');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('share_item_id')->default(0);
            $table->unsignedBigInteger('amount')->default(0);
            $table->timestamps();
            $table->unique(['clan_id', 'level', 'user_id', 'share_item_id'], 'clan_wh_contrib_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clan_warehouse_contributions');
        Schema::dropIfExists('clan_warehouse_level_items');
        Schema::dropIfExists('clan_warehouse_levels');
        Schema::table('clans', function (Blueprint $table): void {
            $table->dropColumn('warehouse_level');
        });
    }
};
