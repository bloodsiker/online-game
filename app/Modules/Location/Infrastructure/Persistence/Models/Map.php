<?php

namespace App\Modules\Location\Infrastructure\Persistence\Models;

use App\Modules\Influence\Infrastructure\Persistence\Models\MapInfluenceLevel;
use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Map extends Model
{
    use HasFactory, HasLegacyTranslations;

    public $translatable = ['name'];

    protected $fillable = ['parent_id', 'name', 'folder', 'slug', 'resp_location_id', 'has_gathering_field', 'is_listed', 'gathering_field_image', 'profile_image'];

    protected function casts(): array
    {
        return [
            'has_gathering_field' => 'boolean',
            'is_listed' => 'boolean',
        ];
    }

    protected function gatheringFieldImage(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => $value !== null ? resolve_storage_image_url($value) : null);
    }

    protected function profileImage(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => $value !== null ? resolve_storage_image_url($value) : null);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Map::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Map::class, 'parent_id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class, 'map_id');
    }

    public function gatheringResources(): HasMany
    {
        return $this->hasMany(MapGatheringResource::class);
    }

    public function influenceLevels(): HasMany
    {
        return $this->hasMany(MapInfluenceLevel::class)->orderBy('required_influence');
    }
}
