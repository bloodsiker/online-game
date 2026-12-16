<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * share_item_effects.effect_type: ENUM → VARCHAR(32).
 *
 * Каждый новый эффект предмета требовал отдельной миграции `ALTER ... MODIFY ENUM`, а предмет с новым эффектом
 * нельзя было завести, пока она не выполнена. Допустимые значения теперь определяет только PHP-enum ItemEffectType
 * (cast в модели ShareItemEffect), новые эффекты миграций не требуют. Существующие значения сохраняются как есть.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $column = DB::selectOne('SHOW COLUMNS FROM share_item_effects WHERE Field = ?', ['effect_type']);
        if ($column !== null && str_starts_with(strtolower($column->Type), 'enum(')) {
            $nullability = $column->Null === 'YES' ? 'NULL DEFAULT NULL' : 'NOT NULL';
            DB::statement("ALTER TABLE share_item_effects MODIFY effect_type VARCHAR(32) {$nullability}");
        }
    }

    public function down(): void
    {
        // Список значений enum не восстанавливаем: VARCHAR — надмножество, на него ссылаются предметы, настроенные в админке.
    }
};
