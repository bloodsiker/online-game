<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Infrastructure\Persistence\Models;

use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class GodTreasuryKey extends Model
{
    protected $table = 'god_treasury_keys';

    protected $guarded = [];

    /** @return list<int> */
    public static function shareItemIds(): array
    {
        return self::query()->orderBy('id')->pluck('share_item_id')->map(static fn ($id): int => (int) $id)->all();
    }

    public function shareItem(): BelongsTo
    {
        return $this->belongsTo(ShareItem::class, 'share_item_id');
    }
}
