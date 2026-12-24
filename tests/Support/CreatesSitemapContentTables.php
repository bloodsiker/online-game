<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Карта сайта (/sitemap.xml) собирает публичные страницы игры: карты, предметы, монстры, NPC, кланы, игроки.
 * Тестам библиотеки и форума эти таблицы нужны пустыми, чтобы sitemap вообще строился.
 */
trait CreatesSitemapContentTables
{
    protected function createSitemapContentTables(): void
    {
        Schema::create('maps', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->nullable();
            $table->string('folder')->default('');
            $table->timestamps();
        });
        Schema::create('share_items', function (Blueprint $table): void {
            $table->id();
            $table->string('element', 16)->nullable();
            $table->timestamps();
        });
        Schema::create('monsters', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_training_dummy')->default(false);
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_power')->default(0);
            $table->json('element_resists')->nullable();
            $table->timestamps();
        });
        Schema::create('npcs', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_active')->default(true);
            $table->string('uuid')->nullable();
            $table->timestamps();
        });
        Schema::create('clans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('warehouse_level')->default(1);
            $table->timestamps();
        });
        // Бестиарий в карте сайта: карты, где на локациях есть монстры.
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('map_id')->nullable();
        });
        Schema::create('location_has_monsters', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('monster_id');
            $table->unsignedTinyInteger('aggression')->nullable();
        });
        Schema::create('players', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->default(0);
            $table->integer('lvl')->default(1);
            $table->timestamps();
        });
    }
}
