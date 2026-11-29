<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Лисички, Белый гриб, Мерцающий мухомор. */
    private const MUSHROOMS = [2380, 2381, 2382];

    /** Эхоцвет. */
    private const PLANTS = [2446];

    public function up(): void
    {
        DB::table('share_items')->whereIn('id', self::MUSHROOMS)->where('type', 'resource')->update(['type' => 'mushroom']);
        DB::table('share_items')->whereIn('id', self::PLANTS)->where('type', 'resource')->update(['type' => 'plant']);
    }

    public function down(): void
    {
        DB::table('share_items')->whereIn('id', self::MUSHROOMS)->where('type', 'mushroom')->update(['type' => 'resource']);
        DB::table('share_items')->whereIn('id', self::PLANTS)->where('type', 'plant')->update(['type' => 'resource']);
    }
};
