<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appearance_pool_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appearance_event_id')->constrained('appearance_events')->cascadeOnDelete();
            $table->foreignId('share_item_id')->nullable()->constrained('share_items')->restrictOnDelete();
            $table->foreignId('monster_id')->nullable()->constrained('monsters')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('weight')->default(1);
            $table->timestamps();
            $table->unique(['appearance_event_id', 'share_item_id']);
            $table->unique(['appearance_event_id', 'monster_id']);
        });
        Schema::create('appearance_message_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appearance_event_id')->constrained('appearance_events')->cascadeOnDelete();
            $table->string('phase', 20);
            $table->json('text');
            $table->timestamps();
            $table->index(['appearance_event_id', 'phase']);
        });
        DB::transaction(function (): void {
            DB::table('appearance_events')->orderBy('id')->chunkById(100, function ($events): void {
                foreach ($events as $event) {
                    foreach (json_decode($event->pool, true, 512, JSON_THROW_ON_ERROR) as $entry) {
                        DB::table('appearance_pool_entries')->insert([
                            'appearance_event_id' => $event->id,
                            'share_item_id' => $event->type === 'item' ? $entry['id'] : null,
                            'monster_id' => $event->type === 'monster' ? $entry['id'] : null,
                            'quantity' => $entry['quantity'], 'weight' => $entry['weight'],
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    foreach (json_decode($event->messages, true, 512, JSON_THROW_ON_ERROR) as $phase => $variants) {
                        foreach ($variants as $variant) {
                            DB::table('appearance_message_variants')->insert([
                                'appearance_event_id' => $event->id, 'phase' => $phase,
                                'text' => json_encode($variant, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                                'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                    }
                }
            });
        });
        // Active runs retain their independent snapshots; only template storage changes.
        Schema::table('appearance_events', fn (Blueprint $table) => $table->dropColumn(['pool', 'messages']));
    }

    public function down(): void
    {
        Schema::table('appearance_events', function (Blueprint $table): void {
            $table->json('pool')->nullable();
            $table->json('messages')->nullable();
        });
        DB::table('appearance_events')->orderBy('id')->chunkById(100, function ($events): void {
            foreach ($events as $event) {
                $pool = DB::table('appearance_pool_entries')->where('appearance_event_id', $event->id)->orderBy('id')->get()
                    ->map(fn ($entry) => ['id' => $entry->share_item_id ?? $entry->monster_id, 'quantity' => $entry->quantity, 'weight' => $entry->weight])->all();
                $messages = [];
                foreach (DB::table('appearance_message_variants')->where('appearance_event_id', $event->id)->orderBy('id')->get() as $variant) {
                    $messages[$variant->phase][] = json_decode($variant->text, true, 512, JSON_THROW_ON_ERROR);
                }
                DB::table('appearance_events')->where('id', $event->id)->update(['pool' => json_encode($pool, JSON_THROW_ON_ERROR), 'messages' => json_encode($messages, JSON_THROW_ON_ERROR)]);
            }
        });
        Schema::dropIfExists('appearance_message_variants');
        Schema::dropIfExists('appearance_pool_entries');
    }
};
