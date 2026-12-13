<?php

declare(strict_types=1);

namespace App\Modules\Monster\Infrastructure\Persistence\Models;

use App\Modules\Battle\Domain\Enums\BossMechanicType;
use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Справочник способностей боссов: название, описание, иконка и пресет конфига.
 * Поведение определяет mechanic_type; у конкретного босса остаются триггеры и отличия конфига.
 */
class BossAbility extends Model
{
    use HasLegacyTranslations;

    /** @var list<string> */
    public $translatable = ['name', 'description'];

    protected $fillable = ['slug', 'mechanic_type', 'name', 'description', 'icon', 'default_config'];

    protected $casts = [
        'mechanic_type' => BossMechanicType::class,
        'default_config' => 'array',
    ];

    protected function icon(): Attribute
    {
        return Attribute::make(get: fn (?string $value): ?string => $value === null ? null : resolve_storage_image_url($value));
    }

    public function mechanics(): HasMany
    {
        return $this->hasMany(BossMechanic::class);
    }

    /** Иконка способности, иначе иконка типа механики (файл или общая заглушка). */
    public function iconUrl(): string
    {
        return $this->icon ?: $this->mechanic_type->iconUrl();
    }
}
