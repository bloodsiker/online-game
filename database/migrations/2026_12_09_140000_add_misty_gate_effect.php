<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('locations')->where('id', 102)->whereNotNull('image')->whereNull('visual_effect')->update([
            'visual_effect' => json_encode(['preset' => 'misty_gate', 'placement' => 'image'], JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        DB::table('locations')->where('id', 102)->where('visual_effect->preset', 'misty_gate')->update(['visual_effect' => null]);
    }
};
