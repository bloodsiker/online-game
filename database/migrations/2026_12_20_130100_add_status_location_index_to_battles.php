<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Активный бой — один из десятков тысяч, а фильтр по status шёл полным перебором battles
// (тик ядов, состояния игроков, проверки «в бою ли»). На проде индекс уже создан вручную.
return new class extends Migration
{
    private const INDEX = 'battles_status_location_index';

    public function up(): void
    {
        if (Schema::hasIndex('battles', self::INDEX)) {
            return;
        }

        Schema::table('battles', function (Blueprint $table): void {
            $table->index(['status', 'location_id'], self::INDEX);
        });
    }

    public function down(): void
    {
        if (! Schema::hasIndex('battles', self::INDEX)) {
            return;
        }

        Schema::table('battles', function (Blueprint $table): void {
            $table->dropIndex(self::INDEX);
        });
    }
};
