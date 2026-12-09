<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('locations')->where('id', 101)->whereNotNull('image')->whereNull('visual_effect')->update([
            'visual_effect' => json_encode(['preset' => 'southern_gate', 'placement' => 'image'], JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        DB::table('locations')->where('id', 101)->where('visual_effect->preset', 'southern_gate')->update(['visual_effect' => null]);
    }
};
