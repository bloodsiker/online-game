<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Фоновый тик DoT на монстрах снимает урон каждые 2 сек, а в лог пишет сумму раз в 10 сек:
 * тут копится урон/опыт с последней строки лога.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monster_active_effects', function (Blueprint $table): void {
            $table->unsignedInteger('pending_log_damage')->default(0)->after('current_value');
            $table->unsignedInteger('pending_log_exp')->default(0)->after('pending_log_damage');
            $table->timestamp('last_logged_at')->nullable()->after('last_tick_at');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::table('monster_active_effects', function (Blueprint $table): void {
            $table->dropIndex(['type']);
            $table->dropColumn(['pending_log_damage', 'pending_log_exp', 'last_logged_at']);
        });
    }
};
