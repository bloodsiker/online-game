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
        Schema::table('monster_drop_logs', function (Blueprint $table): void {
            $table->unsignedBigInteger('item_id')->nullable()->after('share_item_id')->comment('Конкретный предмет, выпавший на землю');
            $table->unsignedBigInteger('picked_up_by_user_id')->nullable()->after('delivery');
            $table->timestamp('picked_up_at')->nullable()->after('picked_up_by_user_id');

            $table->index('item_id');
        });

        // Старые записи «на землю»: предмет создаётся в ту же секунду, что и строка лога.
        DB::table('monster_drop_logs')
            ->where('delivery', 'ground')
            ->whereNull('item_id')
            ->orderBy('id')
            ->get(['id', 'share_item_id', 'created_at'])
            ->each(function (object $log): void {
                $itemId = DB::table('items')
                    ->where('share_item_id', $log->share_item_id)
                    ->whereBetween('created_at', [
                        date('Y-m-d H:i:s', strtotime((string) $log->created_at) - 2),
                        date('Y-m-d H:i:s', strtotime((string) $log->created_at) + 2),
                    ])
                    ->whereNotIn('id', DB::table('monster_drop_logs')->whereNotNull('item_id')->select('item_id'))
                    ->orderBy('id')
                    ->value('id');

                if ($itemId !== null) {
                    DB::table('monster_drop_logs')->where('id', $log->id)->update(['item_id' => $itemId]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('monster_drop_logs', function (Blueprint $table): void {
            $table->dropIndex(['item_id']);
            $table->dropColumn(['item_id', 'picked_up_by_user_id', 'picked_up_at']);
        });
    }
};
