<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Передачи через окно торга пишутся в item_action_logs с action = trade и ссылкой на сделку.
 * Для уже завершённых сделок переносим то, что ещё можно восстановить: в сделке хранятся
 * только id ячеек рюкзака, и слитые/разделённые при передаче стопки уже не найти.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_action_logs', function (Blueprint $table): void {
            $table->enum('action', ['drop', 'sell', 'give', 'trade'])->change();
            $table->foreignId('player_trade_session_id')->nullable()->after('target_user_id')
                ->constrained('player_trade_sessions')->nullOnDelete();
        });

        $this->backfillCompletedTrades();
    }

    public function down(): void
    {
        DB::table('item_action_logs')->where('action', 'trade')->delete();
        Schema::table('item_action_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('player_trade_session_id');
            $table->enum('action', ['drop', 'sell', 'give'])->change();
        });
    }

    private function backfillCompletedTrades(): void
    {
        $sessions = DB::table('player_trade_sessions')->where('status', 'completed')->orderBy('id')->get();
        foreach ($sessions as $session) {
            $sides = [
                [(int) $session->initiator_user_id, (int) $session->target_user_id, $session->initiator_offer],
                [(int) $session->target_user_id, (int) $session->initiator_user_id, $session->target_offer],
            ];
            $rows = [];
            foreach ($sides as [$ownerId, $receiverId, $offer]) {
                $items = (json_decode((string) $offer, true) ?: [])['items'] ?? [];
                foreach ($items as $backpackId => $count) {
                    $item = DB::table('backpacks')
                        ->join('items', 'items.id', '=', 'backpacks.item_id')
                        ->join('share_items', 'share_items.id', '=', 'items.share_item_id')
                        ->where('backpacks.id', (int) $backpackId)
                        ->first(['share_items.id as share_item_id', 'share_items.name', 'share_items.name_legacy', 'items.upgrade_lvl']);
                    if ($item === null) {
                        continue;
                    }
                    $names = json_decode((string) $item->name, true);
                    $at = $session->completed_at ?? $session->updated_at;
                    $rows[] = [
                        'user_id' => $ownerId,
                        'share_item_id' => (int) $item->share_item_id,
                        'item_name' => (string) ($names['ru'] ?? $item->name_legacy ?? '—'),
                        'upgrade_lvl' => (int) $item->upgrade_lvl,
                        'action' => 'trade',
                        'count' => max(1, (int) $count),
                        'money' => null,
                        'target_user_id' => $receiverId,
                        'player_trade_session_id' => (int) $session->id,
                        'created_at' => $at,
                        'updated_at' => $at,
                    ];
                }
            }
            if ($rows !== []) {
                DB::table('item_action_logs')->insert($rows);
            }
        }
    }
};
