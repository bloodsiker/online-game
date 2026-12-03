<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appearance_events', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type', 20);
            $table->unsignedInteger('duration_minutes');
            $table->json('map_ids');
            $table->json('pool');
            $table->json('messages');
            $table->timestamps();
        });
        Schema::create('appearance_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appearance_event_id')->constrained('appearance_events')->restrictOnDelete();
            $table->string('type', 20);
            $table->string('status', 20)->default('active');
            $table->foreignId('map_id')->constrained('maps')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->json('snapshot');
            $table->json('announcements')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });
        foreach (['item_on_locations', 'monster_on_locations'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->foreignId('appearance_run_id')->nullable()->constrained('appearance_runs')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['item_on_locations', 'monster_on_locations'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('appearance_run_id'));
        }
        Schema::dropIfExists('appearance_runs');
        Schema::dropIfExists('appearance_events');
    }
};
