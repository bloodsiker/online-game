<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_deliveries', function (Blueprint $table): void {
            $table->unsignedInteger('duration_seconds')->default(600)->after('quantity');
            $table->unsignedTinyInteger('speed_level')->default(1)->after('duration_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_deliveries', function (Blueprint $table): void {
            $table->dropColumn(['speed_level', 'duration_seconds']);
        });
    }
};
