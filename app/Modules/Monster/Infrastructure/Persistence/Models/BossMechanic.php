<?php

declare(strict_types=1);

namespace App\Modules\Monster\Infrastructure\Persistence\Models;

use App\Modules\Battle\Application\Services\Combat\Boss\BossMechanicInterface;
use App\Modules\Battle\Domain\Enums\BossMechanicType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BossMechanic extends Model
{
    protected $fillable = [
        'monster_id', 'boss_ability_id', 'mechanic_type', 'image', 'mechanic_class',
        'trigger_hp_percent', 'trigger_turn', 'config',
        'priority', 'is_active',
    ];

    protected $casts = [
        'config' => 'array',
        'is_active' => 'boolean',
        'mechanic_type' => BossMechanicType::class,
    ];

    protected function image(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => resolve_storage_image_url($value));
    }

    public function monster(): BelongsTo
    {
        return $this->belongsTo(Monster::class);
    }

    public function ability(): BelongsTo
    {
        return $this->belongsTo(BossAbility::class, 'boss_ability_id');
    }

    /**
     * Итоговый конфиг для боя: пресет способности из справочника, поверх него — ключи босса.
     *
     * @return array<string, mixed>
     */
    public function effectiveConfig(): array
    {
        return array_merge($this->ability?->default_config ?? [], $this->config ?? []);
    }

    /** Иконка: своя у механики босса → у способности → у типа механики. */
    public function iconUrl(): string
    {
        return $this->image ?: ($this->ability?->iconUrl() ?? $this->mechanic_type->iconUrl());
    }

    /** Описание из справочника, если оно заполнено. */
    public function abilityDescription(): ?string
    {
        $description = trim((string) $this->ability?->description);

        return $description === '' ? null : $description;
    }

    /**
     * Отримати екземпляр класу механіки через Enum
     */
    public function getInstance(): BossMechanicInterface
    {
        if (! $this->mechanic_type instanceof BossMechanicType) {
            throw new \InvalidArgumentException(
                "Invalid mechanic type: {$this->mechanic_type}"
            );
        }

        $class = $this->mechanic_type->getClass();

        if (! class_exists($class)) {
            throw new \RuntimeException(
                "Mechanic class {$class} not found for type {$this->mechanic_type->value}"
            );
        }

        // Через контейнер, а не new — щоб механіки могли отримувати додаткові
        // залежності (репозиторії тощо) поза єдиним параметром $mechanic.
        return app($class, ['mechanic' => $this]);
    }

    /**
     * Отримати назву механіки
     */
    public function getLabel(): string
    {
        $name = trim((string) $this->ability?->name);

        return $name !== '' ? $name : ($this->mechanic_type?->getLabel() ?? 'Unknown');
    }

    /**
     * Отримати іконку механіки
     */
    public function getIcon(): string
    {
        return $this->mechanic_type?->getIcon() ?? '❓';
    }

    /**
     * Scope для фільтрації по типу
     */
    public function scopeOfType($query, BossMechanicType|string $type)
    {
        if (is_string($type)) {
            $type = BossMechanicType::tryFrom($type);
        }

        return $query->where('mechanic_type', $type);
    }
}
