<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appearance_pool_entries', function (Blueprint $table): void {
            // A null upper bound keeps legacy entries at their fixed quantity.
            $table->unsignedInteger('quantity_max')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appearance_pool_entries', fn (Blueprint $table) => $table->dropColumn('quantity_max'));
    }
};
