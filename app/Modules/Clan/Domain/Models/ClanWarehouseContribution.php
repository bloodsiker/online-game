<?php

declare(strict_types=1);

namespace App\Modules\Clan\Domain\Models;

use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Сколько игрок сдал на постройку уровня хранилища. share_item_id = 0 — монеты.
 *
 * @property int $clan_id
 * @property int $level
 * @property int $user_id
 * @property int $share_item_id
 * @property int $amount
 */
class ClanWarehouseContribution extends Model
{
    public const MONEY = 0;

    protected $fillable = ['clan_id', 'level', 'user_id', 'share_item_id', 'amount'];

    protected $casts = ['level' => 'integer', 'user_id' => 'integer', 'share_item_id' => 'integer', 'amount' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
