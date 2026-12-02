<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_networks', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });
        Schema::table('structures', function (Blueprint $table): void {
            $table->foreignId('warehouse_network_id')->nullable()->constrained('warehouse_networks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('structures', fn (Blueprint $table) => $table->dropConstrainedForeignId('warehouse_network_id'));
        Schema::dropIfExists('warehouse_networks');
    }
};
