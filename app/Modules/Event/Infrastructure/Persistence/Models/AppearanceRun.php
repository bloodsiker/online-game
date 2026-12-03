<?php

declare(strict_types=1);

namespace App\Modules\Event\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

final class AppearanceRun extends Model
{
    protected $guarded = [];

    protected $casts = ['snapshot' => 'array', 'announcements' => 'array', 'expires_at' => 'datetime', 'finished_at' => 'datetime'];
}
