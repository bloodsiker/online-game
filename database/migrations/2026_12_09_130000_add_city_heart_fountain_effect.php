<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('locations')->where('id', 6)->whereNotNull('image')->whereNull('visual_effect')->update([
            'visual_effect' => json_encode(['preset' => 'city_fountain', 'placement' => 'image'], JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        DB::table('locations')->where('id', 6)->where('visual_effect->preset', 'city_fountain')->update(['visual_effect' => null]);
    }
};
