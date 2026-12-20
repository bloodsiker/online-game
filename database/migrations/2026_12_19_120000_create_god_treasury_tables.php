<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Одна строка: где карта, где дверь и зал, чем заряжать, сколько длится поиск ключей, продление.
        Schema::create('god_treasury_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dungeon_id')->nullable()->constrained('dungeons')->nullOnDelete();
            $table->foreignId('door_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('hall_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('spark_share_item_id')->nullable()->constrained('share_items')->nullOnDelete();
            $table->unsignedInteger('keys_phase_seconds')->default(900);
            $table->unsignedInteger('extension_seconds')->default(30);
            $table->unsignedTinyInteger('extension_chance_percent')->default(20);
            $table->timestamps();
        });

        // Редкость руны: незаряженная → заряженная, цена зарядки, время в зале, сундуки.
        Schema::create('god_treasury_tiers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rune_share_item_id')->unique()->constrained('share_items');
            $table->foreignId('charged_share_item_id')->unique()->constrained('share_items');
            $table->foreignId('chest_share_item_id')->constrained('share_items');
            $table->unsignedInteger('spark_cost');
            $table->unsignedInteger('hall_seconds');
            $table->unsignedSmallInteger('chest_count');
            $table->unsignedSmallInteger('chest_open_seconds')->default(12);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('god_treasury_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('share_item_id')->unique()->constrained('share_items');
            $table->timestamps();
        });

        // Места печатей на карте; name — «Печать Бога Мёртвых» и т.д.
        Schema::create('god_treasury_mechanism_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('location_id')->unique()->constrained('locations');
            $table->json('name');
            $table->timestamps();
        });

        Schema::create('god_treasury_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            // Сессия удаляется координатором раньше, чем слушатель убирает сундуки, — поэтому не каскад, а обнуление.
            $table->foreignId('dungeon_session_id')->nullable()->unique()->constrained('dungeon_sessions')->nullOnDelete();
            $table->foreignId('tier_id')->constrained('god_treasury_tiers');
            $table->string('phase', 16);
            $table->timestamp('phase_ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('god_treasury_run_mechanisms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('run_id')->constrained('god_treasury_runs')->cascadeOnDelete();
            $table->foreignId('slot_id')->constrained('god_treasury_mechanism_slots');
            $table->foreignId('key_share_item_id')->constrained('share_items');
            $table->timestamp('opened_at')->nullable();
            $table->unique(['run_id', 'slot_id']);
        });

        Schema::create('god_treasury_chests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('run_id')->constrained('god_treasury_runs')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->timestamp('opening_completes_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['god_treasury_chests', 'god_treasury_run_mechanisms', 'god_treasury_runs', 'god_treasury_mechanism_slots',
            'god_treasury_keys', 'god_treasury_tiers', 'god_treasury_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
