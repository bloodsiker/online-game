<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const WELL_IMAGE = '/img/location/bottomless-well-entrance.webp';

    public function up(): void
    {
        Schema::table('locations', fn (Blueprint $table) => $table->json('visual_effect')->nullable());

        DB::table('locations')->where('id', 1888)->whereNull('image')->update(['image' => self::WELL_IMAGE]);
        DB::table('locations')->where('id', 1888)->update([
            'visual_effect' => json_encode(['preset' => 'bottomless_well', 'placement' => 'image'], JSON_THROW_ON_ERROR),
        ]);

        $giftPoint = DB::table('structures')->where('location_id', 5)->where('type', 'holiday_gifts')
            ->where('is_active', true)->orderBy('id')->value('id');

        DB::table('locations')->where('id', 5)->update([
            'visual_effect' => json_encode([
                'preset' => 'holiday_tree',
                'placement' => 'background',
                'position' => 'right',
                'size' => 100,
                'structure_id' => $giftPoint,
            ], JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        DB::table('locations')->where('id', 1888)->where('image', self::WELL_IMAGE)->update(['image' => null]);
        Schema::table('locations', fn (Blueprint $table) => $table->dropColumn('visual_effect'));
    }
};
