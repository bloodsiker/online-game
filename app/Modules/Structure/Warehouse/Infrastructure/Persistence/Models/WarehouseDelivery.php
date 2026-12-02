<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models;

use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseDelivery extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'arrives_at' => 'datetime',
        'delivered_at' => 'datetime',
        'duration_seconds' => 'integer',
        'speed_level' => 'integer',
    ];

    public function source(): BelongsTo
    {
        return $this->belongsTo(Structure::class, 'source_structure_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Structure::class, 'target_structure_id');
    }
}
