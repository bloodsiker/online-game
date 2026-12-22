<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Стихии: оружие несёт одну атакующую стихию в самом предмете, части доспеха — сопротивления
 * в item_element_resists, камень стихии хранит свою стихию в share_items.element, монстр — атаку и сопротивления.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_value')->default(0);
        });

        Schema::create('item_element_resists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('element', 16);
            $table->unsignedSmallInteger('value')->default(0);
            $table->timestamps();
            $table->unique(['item_id', 'element']);
        });

        Schema::table('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable()->comment('Стихия камня стихии');
        });

        Schema::table('monsters', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_power')->default(0);
            $table->json('element_resists')->nullable()->comment('{"fire": 40, "water": 10}');
        });
    }

    public function down(): void
    {
        Schema::table('monsters', function (Blueprint $table): void {
            $table->dropColumn(['element', 'element_power', 'element_resists']);
        });
        Schema::table('share_items', function (Blueprint $table): void {
            $table->dropColumn('element');
        });
        Schema::dropIfExists('item_element_resists');
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn(['element', 'element_value']);
        });
    }
};
