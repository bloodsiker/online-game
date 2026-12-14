<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('world_events', function (Blueprint $table): void {
            $table->unsignedInteger('repeat_interval_max_minutes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('world_events', function (Blueprint $table): void {
            $table->dropColumn('repeat_interval_max_minutes');
        });
    }
};
