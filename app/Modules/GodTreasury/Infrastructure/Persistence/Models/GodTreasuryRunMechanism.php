<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class GodTreasuryRunMechanism extends Model
{
    public $timestamps = false;

    protected $table = 'god_treasury_run_mechanisms';

    protected $guarded = [];

    protected $casts = ['opened_at' => 'datetime'];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(GodTreasuryMechanismSlot::class, 'slot_id');
    }
}
