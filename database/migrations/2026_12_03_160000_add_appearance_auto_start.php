<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appearance_events', function (Blueprint $table): void {
            $table->boolean('auto_start_enabled')->default(false);
            $table->unsignedInteger('repeat_min_minutes')->nullable();
            $table->unsignedInteger('repeat_max_minutes')->nullable();
            $table->timestamp('next_start_at')->nullable();
            $table->text('auto_start_error')->nullable();
            $table->index(['auto_start_enabled', 'next_start_at'], 'appearance_auto_start_due');
        });
    }

    public function down(): void
    {
        Schema::table('appearance_events', function (Blueprint $table): void {
            $table->dropIndex('appearance_auto_start_due');
            $table->dropColumn(['auto_start_enabled', 'repeat_min_minutes', 'repeat_max_minutes', 'next_start_at', 'auto_start_error']);
        });
    }
};
