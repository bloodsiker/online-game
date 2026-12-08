<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Бесконечный режим survival-данжа («Бездонный Колодец»): волны по арене из нескольких локаций,
 * сила мобов растёт множителем от номера волны, копилка золота и сундуки на контрольных точках, рекорды.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dungeons', function (Blueprint $table): void {
            $table->boolean('is_endless')->default(false)->after('wave_count');
            $table->decimal('power_per_wave', 6, 3)->default(0.05)->after('is_endless');
            $table->decimal('chance_per_wave', 6, 3)->default(0.03)->after('power_per_wave');
            $table->unsignedSmallInteger('wave_monsters_base')->default(4)->after('chance_per_wave');
            $table->unsignedSmallInteger('wave_monsters_step')->default(5)->after('wave_monsters_base');
            $table->unsignedSmallInteger('wave_monsters_max')->default(10)->after('wave_monsters_step');
            $table->unsignedSmallInteger('wave_monsters_per_extra_player')->default(2)->after('wave_monsters_max');
            $table->unsignedSmallInteger('checkpoint_every')->default(5)->after('wave_monsters_per_extra_player');
            $table->unsignedSmallInteger('boss_every')->default(10)->after('checkpoint_every');
            $table->unsignedInteger('wave_gold_base')->default(0)->after('boss_every');
        });

        Schema::table('dungeon_sessions', function (Blueprint $table): void {
            $table->unsignedInteger('cleared_wave')->default(0)->after('current_wave');
            $table->unsignedBigInteger('pending_gold')->default(0)->after('cleared_wave');
        });

        Schema::table('monster_on_locations', function (Blueprint $table): void {
            $table->decimal('power', 8, 3)->default(1)->after('aggression');
            $table->decimal('chance_power', 8, 3)->default(1)->after('power');
        });

        Schema::create('dungeon_wave_pools', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dungeon_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('wave_from')->default(1);
            $table->unsignedInteger('wave_to')->nullable();
            $table->foreignId('monster_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->boolean('is_boss')->default(false);
            $table->unsignedTinyInteger('aggression')->nullable();
            $table->timestamps();
            $table->index(['dungeon_id', 'wave_from']);
        });

        Schema::create('dungeon_checkpoint_rewards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dungeon_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('every_waves')->default(5);
            $table->unsignedInteger('wave_from')->default(1);
            $table->unsignedInteger('wave_to')->nullable();
            $table->foreignId('share_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount')->default(1);
            $table->decimal('drop_chance', 6, 3)->default(100);
            $table->timestamps();
            $table->index(['dungeon_id', 'every_waves']);
        });

        Schema::create('dungeon_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dungeon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->boolean('is_group')->default(false);
            $table->unsignedInteger('best_wave')->default(0);
            $table->unsignedTinyInteger('party_size')->default(1);
            $table->dateTime('achieved_at');
            $table->timestamps();
            $table->unique(['dungeon_id', 'user_id', 'week_start', 'is_group']);
            $table->index(['dungeon_id', 'week_start', 'is_group', 'best_wave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dungeon_records');
        Schema::dropIfExists('dungeon_checkpoint_rewards');
        Schema::dropIfExists('dungeon_wave_pools');

        Schema::table('monster_on_locations', function (Blueprint $table): void {
            $table->dropColumn(['power', 'chance_power']);
        });

        Schema::table('dungeon_sessions', function (Blueprint $table): void {
            $table->dropColumn(['cleared_wave', 'pending_gold']);
        });

        Schema::table('dungeons', function (Blueprint $table): void {
            $table->dropColumn([
                'is_endless', 'power_per_wave', 'chance_per_wave',
                'wave_monsters_base', 'wave_monsters_step', 'wave_monsters_max', 'wave_monsters_per_extra_player',
                'checkpoint_every', 'boss_every', 'wave_gold_base',
            ]);
        });
    }
};
