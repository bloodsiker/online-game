<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Проверка «игрок в активном бою» шла по индексу user_id и перебирала все бои игрока (~22 тыс. строк).
// На проде индекс уже создан вручную — поэтому проверка на существование.
return new class extends Migration
{
    private const INDEX = 'battle_details_user_status_battle_index';

    public function up(): void
    {
        if (Schema::hasIndex('battle_details', self::INDEX)) {
            return;
        }

        Schema::table('battle_details', function (Blueprint $table): void {
            $table->index(['user_id', 'status', 'battle_id'], self::INDEX);
        });
    }

    public function down(): void
    {
        if (! Schema::hasIndex('battle_details', self::INDEX)) {
            return;
        }

        Schema::table('battle_details', function (Blueprint $table): void {
            $table->dropIndex(self::INDEX);
        });
    }
};
