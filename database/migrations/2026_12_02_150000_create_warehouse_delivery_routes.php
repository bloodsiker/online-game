<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_delivery_routes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('structure_a_id')->constrained('structures')->cascadeOnDelete();
            $table->foreignId('structure_b_id')->constrained('structures')->cascadeOnDelete();
            $table->unsignedSmallInteger('base_duration_minutes')->default(10);
            $table->timestamps();
            $table->unique(['structure_a_id', 'structure_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_delivery_routes');
    }
};
