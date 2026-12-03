<?php

declare(strict_types=1);

namespace App\Modules\Event\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AppearanceMessageVariant extends Model
{
    public const PHASES = ['start' => 'Начало', 'success' => 'Предмет найден / монстр убит', 'expired' => 'Время вышло'];

    protected $guarded = [];

    protected $casts = ['text' => 'array'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(AppearanceEvent::class, 'appearance_event_id');
    }
}
