<?php

declare(strict_types=1);

namespace App\Modules\Battle\Domain\Contracts;

use App\Modules\Battle\Domain\Models\MonsterDropRecord;

interface MonsterDropLogWriter
{
    /**
     * Пишет выпавшие предметы одним insert. Ошибка записи лога не должна ломать выдачу дропа.
     *
     * @param  list<MonsterDropRecord>  $records
     */
    public function write(array $records): void;

    /**
     * Отмечает, что выпавший на землю предмет поднял игрок.
     */
    public function markPickedUp(int $itemId, int $userId): void;
}
