<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('share_items', function (Blueprint $table): void {
            $table->unsignedSmallInteger('container_capacity')->nullable();
            $table->json('container_allowed_types')->nullable();
        });

        Schema::create('item_container_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('container_item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('item_id')->unique()->constrained('items')->cascadeOnDelete();
            $table->unsignedInteger('count');
        });
    }

    public function down(): void
    {
        if (DB::table('item_container_entries')->exists() || DB::table('share_items')->where('type', 'container')->exists()) {
            throw new RuntimeException('Remove container templates before rolling back their storage.');
        }

        Schema::dropIfExists('item_container_entries');
        Schema::table('share_items', fn (Blueprint $table) => $table->dropColumn(['container_capacity', 'container_allowed_types']));
    }
};
