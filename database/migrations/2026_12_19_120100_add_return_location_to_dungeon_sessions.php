<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dungeon_sessions', function (Blueprint $table): void {
            // Куда вернуть игрока при выходе; null — как раньше, dungeons.return_location_id.
            $table->foreignId('return_location_id')->nullable()->after('user_id')->constrained('locations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('dungeon_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('return_location_id');
        });
    }
};
