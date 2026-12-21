<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Группы восстановления делятся на здоровье и ману:
 * recovery_potion → recovery_potion_hp, recovery_food → recovery_food_hp.
 * Откаты игроков по старым ключам переносятся вместе с группами.
 */
return new class extends Migration
{
    private const RENAMES = [
        'recovery_potion' => 'recovery_potion_hp',
        'recovery_food' => 'recovery_food_hp',
    ];

    public function up(): void
    {
        foreach (self::RENAMES as $old => $new) {
            DB::table('share_items')->where('effect_group', $old)->update(['effect_group' => $new]);
            DB::table('player_item_group_cooldowns')->where('effect_group', $old)->update(['effect_group' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::RENAMES as $old => $new) {
            DB::table('share_items')->where('effect_group', $new)->update(['effect_group' => $old]);
            DB::table('player_item_group_cooldowns')->where('effect_group', $new)->update(['effect_group' => $old]);
        }
    }
};
