<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Строение «Вход в данж» на локации: ведёт на страницу данжа (structures.dungeon_id) с кнопкой входа. */
return new class extends Migration
{
    private const TYPE = 'dungeon_entrance';

    public function up(): void
    {
        $this->updateTypes(true);
    }

    public function down(): void
    {
        DB::table('structures')->where('type', self::TYPE)->delete();
        $this->updateTypes(false);
    }

    private function updateTypes(bool $add): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $column = DB::selectOne("SHOW COLUMNS FROM `structures` WHERE Field = 'type'");
        if (! str_starts_with($column->Type, 'enum(')) {
            return;
        }

        $types = str_getcsv(substr($column->Type, 5, -1), ',', "'", '');
        $types = array_values(array_filter($types, fn (string $value): bool => $value !== self::TYPE));
        if ($add) {
            $types[] = self::TYPE;
        }
        $enum = "'".implode("','", $types)."'";
        $nullable = $column->Null === 'YES' ? 'NULL' : 'NOT NULL';
        DB::statement("ALTER TABLE `structures` MODIFY type ENUM({$enum}) {$nullable} DEFAULT 'shop'");
    }
};
