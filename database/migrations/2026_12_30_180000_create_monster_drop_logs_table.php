<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monster_drop_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->comment('Получатель дропа (владелец лута)');
            $table->unsignedBigInteger('party_id')->nullable();
            $table->unsignedBigInteger('clan_id')->nullable()->comment('Для кланового босса — клан, на склад которого ушёл дроп');
            $table->unsignedBigInteger('monster_id')->nullable();
            $table->string('monster_name')->nullable();
            $table->boolean('is_boss')->default(false);
            $table->unsignedBigInteger('share_item_id')->nullable();
            $table->string('item_name')->nullable();
            $table->unsignedInteger('count')->default(1);
            $table->string('delivery', 20)->comment('ground | backpack | auto_loot | clan_warehouse');
            $table->decimal('drop_chance', 8, 3)->nullable();
            $table->unsignedBigInteger('battle_id')->nullable();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->unsignedBigInteger('map_id')->nullable();
            $table->unsignedBigInteger('dungeon_session_id')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
            $table->index(['monster_id', 'created_at']);
            $table->index(['share_item_id', 'created_at']);
            $table->index(['is_boss', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monster_drop_logs');
    }
};
