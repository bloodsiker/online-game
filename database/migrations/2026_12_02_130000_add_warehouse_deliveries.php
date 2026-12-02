<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('clan_id')->nullable()->constrained('clans')->restrictOnDelete();
            $table->foreignId('source_structure_id')->constrained('structures')->restrictOnDelete();
            $table->foreignId('target_structure_id')->constrained('structures')->restrictOnDelete();
            $table->uuid('request_id');
            $table->unsignedBigInteger('fee');
            $table->unsignedBigInteger('quantity');
            $table->timestamp('arrives_at')->index();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'request_id']);
            $table->index(['target_structure_id', 'delivered_at']);
        });
        foreach (['warehouses', 'clan_warehouses'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->foreignId('delivery_id')->nullable()->constrained('warehouse_deliveries')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['warehouses', 'clan_warehouses'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('delivery_id'));
        }
        Schema::dropIfExists('warehouse_deliveries');
    }
};
