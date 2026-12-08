<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Недельные награды за рейтинг бесконечного данжа: призы по местам (настраиваются на данж),
 * минимальный этаж для призового места и отметка выдачи в рекорде (идемпотентность).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dungeons', function (Blueprint $table): void {
            $table->unsignedInteger('weekly_reward_min_wave')->default(10)->after('wave_gold_base');
        });

        Schema::create('dungeon_weekly_rewards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dungeon_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_group')->default(false);
            $table->unsignedTinyInteger('place');
            $table->foreignId('share_item_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount')->default(0);
            $table->unsignedInteger('diamond')->default(0);
            $table->timestamps();
            $table->unique(['dungeon_id', 'is_group', 'place']);
        });

        Schema::table('dungeon_records', function (Blueprint $table): void {
            $table->unsignedTinyInteger('reward_place')->nullable()->after('achieved_at');
            $table->dateTime('rewarded_at')->nullable()->after('reward_place');
        });
    }

    public function down(): void
    {
        Schema::table('dungeon_records', function (Blueprint $table): void {
            $table->dropColumn(['reward_place', 'rewarded_at']);
        });
        Schema::dropIfExists('dungeon_weekly_rewards');
        Schema::table('dungeons', function (Blueprint $table): void {
            $table->dropColumn('weekly_reward_min_wave');
        });
    }
};
