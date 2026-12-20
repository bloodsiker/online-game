<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Карту можно скрыть со страницы /maps (например, карты Сокровищницы богов и её зал).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maps', function (Blueprint $table): void {
            $table->boolean('is_listed')->default(true)->after('has_gathering_field');
        });

        DB::table('maps')->where('name_legacy', 'like', 'god_treasury:%')->update(['is_listed' => false]);
    }

    public function down(): void
    {
        Schema::table('maps', fn (Blueprint $table) => $table->dropColumn('is_listed'));
    }
};
