<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Вкладки рецептов в мастерских: группы настраиваются в админке (страница «Рецепты профессии»).
        Schema::create('recipe_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->json('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['skill_id', 'sort_order']);
        });

        Schema::table('share_recipes', function (Blueprint $table): void {
            // NULL — рецепт попадает во вкладку автоматически, по типу создаваемого предмета.
            $table->foreignId('recipe_group_id')->nullable()->constrained('recipe_groups')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('share_recipes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recipe_group_id');
        });
        Schema::dropIfExists('recipe_groups');
    }
};
