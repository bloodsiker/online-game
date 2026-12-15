<?php

declare(strict_types=1);

namespace App\Modules\Location\Infrastructure\Persistence\Models;

use App\Modules\Location\Domain\Enums\TrapPlacementMode;
use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Ловушка-шаблон: тип, тексты, урон. Где она стоит — в points (переходы или список локаций зоны)
 * и/или map_id (вся карта); текущие блуждающие очаги — в hotspots.
 *
 * @property int $id
 * @property string $type
 * @property TrapPlacementMode $mode
 * @property int|null $map_id
 * @property int $trigger_chance
 * @property int $active_count
 * @property int $rotate_minutes
 * @property Carbon|null $next_rotate_at
 * @property list<int>|null $excluded_location_ids
 * @property array<string, mixed>|null $config
 * @property bool $is_active
 * @property int|null $location_id только у копии, переданной обработчику: локация, где сработала ловушка
 */
class LocationTrap extends Model
{
    use HasLegacyTranslations;

    public $translatable = ['name'];

    protected $fillable = [
        'type', 'mode', 'map_id', 'trigger_chance', 'active_count', 'rotate_minutes', 'next_rotate_at',
        'excluded_location_ids', 'name', 'config', 'is_active',
    ];

    protected $attributes = [
        'mode' => 'points',
        'trigger_chance' => 100,
        'active_count' => 0,
        'rotate_minutes' => 0,
    ];

    protected function casts(): array
    {
        return [
            'mode' => TrapPlacementMode::class,
            'config' => 'array',
            'excluded_location_ids' => 'array',
            'next_rotate_at' => 'datetime',
            'is_active' => 'boolean',
            'trigger_chance' => 'integer',
            'active_count' => 'integer',
            'rotate_minutes' => 'integer',
        ];
    }

    public function points(): HasMany
    {
        return $this->hasMany(LocationTrapPoint::class)->orderBy('id');
    }

    public function hotspots(): HasMany
    {
        return $this->hasMany(LocationTrapHotspot::class);
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    /** @return list<int> */
    public function excludedLocationIds(): array
    {
        return array_values(array_map('intval', $this->excluded_location_ids ?? []));
    }

    /** Копия для обработчика: знает, на какой локации сработала, и получает доп. настройки точки. */
    public function forLocation(int $locationId, array $extraConfig = []): self
    {
        $copy = $this->replicate();
        $copy->id = $this->id;
        $copy->setAttribute('location_id', $locationId);
        $copy->config = [...($this->config ?? []), ...$extraConfig];

        return $copy;
    }
}
