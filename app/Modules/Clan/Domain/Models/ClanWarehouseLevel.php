<?php

declare(strict_types=1);

namespace App\Modules\Clan\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Уровень постройки кланового хранилища.
 *
 * @property int $id
 * @property int $level
 * @property int $capacity
 * @property int $money
 */
class ClanWarehouseLevel extends Model
{
    protected $fillable = ['level', 'capacity', 'money'];

    protected $casts = ['level' => 'integer', 'capacity' => 'integer', 'money' => 'integer'];

    public function items(): HasMany
    {
        return $this->hasMany(ClanWarehouseLevelItem::class)->orderBy('id');
    }
}
