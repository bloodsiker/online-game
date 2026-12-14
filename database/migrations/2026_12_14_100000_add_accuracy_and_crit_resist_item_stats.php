<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Новые параметры предметов: «Меткость» (accuracy — срезает уворот цели, в единицах уворота)
 * и «Стойкость к критам» (crit_resist — −% к силе входящих критов). PHP-энам ShareItemStatType
 * без расширения MySQL ENUM-колонки роняет запись (см. 2026_11_27_160000).
 */
return new class extends Migration
{
    private const OLD_TYPES = ['attack_min', 'attack_max', 'armor', 'bag_slot', 'belt_slot', 'agility', 'intuition',
        'wisdom', 'intelligence', 'dodge', 'critical', 'magic_attack', 'hp_max', 'block_chance', 'block_flat',
        'block_percent', 'endurance', 'crit_damage', 'magic_resistance', 'magic_critical', 'magic_crit_damage',
        'mana_barrier'];

    private const NEW_TYPES = [...self::OLD_TYPES, 'accuracy', 'crit_resist'];

    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        $list = "'".implode("','", self::NEW_TYPES)."'";
        DB::statement("ALTER TABLE share_item_stats MODIFY stat_type ENUM({$list})");
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::table('share_item_stats')->whereIn('stat_type', ['accuracy', 'crit_resist'])->delete();

        $list = "'".implode("','", self::OLD_TYPES)."'";
        DB::statement("ALTER TABLE share_item_stats MODIFY stat_type ENUM({$list})");
    }
};
