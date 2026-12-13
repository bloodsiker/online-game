<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (DB::table('premium_levels')->orderBy('level')->lockForUpdate()->get() as $level) {
                $bonuses = json_decode($level->bonuses, true, flags: JSON_THROW_ON_ERROR);
                $enabled = (int) $level->level >= 3;
                $bonuses['auto_refill_quiver'] ??= (int) $enabled;
                $bonuses['_enabled']['auto_refill_quiver'] ??= $enabled;

                DB::table('premium_levels')->where('level', $level->level)->update([
                    'bonuses' => json_encode($bonuses, JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Keep any level settings changed by the administrator.
    }
};
