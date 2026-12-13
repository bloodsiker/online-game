<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Сезонные сувениры: новый тип предмета и таблица надетых сувениров (по образцу артефактов). */
return new class extends Migration
{
    public function up(): void
    {
        $this->updateType(true);

        Schema::create('player_souvenirs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('share_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['player_id', 'share_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_souvenirs');
        DB::table('share_items')->where('type', 'souvenir')->update(['type' => 'misc']);
        $this->updateType(false);
    }

    private function updateType(bool $add): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $column = DB::selectOne("SHOW COLUMNS FROM `share_items` WHERE Field = 'type'");
        if (! str_starts_with($column->Type, 'enum(')) {
            return;
        }
        $types = str_getcsv(substr($column->Type, 5, -1), ',', "'", '');
        $types = array_values(array_filter($types, fn (string $value): bool => $value !== 'souvenir'));
        if ($add) {
            $types[] = 'souvenir';
        }
        $enum = "'".implode("','", $types)."'";
        $nullable = $column->Null === 'YES' ? 'NULL' : 'NOT NULL';
        DB::statement("ALTER TABLE `share_items` MODIFY type ENUM({$enum}) {$nullable} DEFAULT 'resource'");
    }
};
