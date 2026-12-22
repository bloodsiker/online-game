<?php

declare(strict_types=1);

namespace App\Modules\Monster\Infrastructure\Persistence\Models;

use App\Modules\Battle\Domain\Contracts\ElementalCombatant;
use App\Modules\Battle\Domain\Contracts\FightHitInterface;
use App\Modules\Battle\Domain\Enums\CombatClass;
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Monster\Domain\Enums\MonsterAttackStyle;
use App\Modules\Monster\Domain\Enums\MonsterAttackType;
use App\Modules\Monster\Domain\Enums\MonsterType;
use App\Modules\Share\Domain\Enums\CombatPassiveType;
use App\Modules\Share\Domain\Enums\Element;
use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Monster extends Model implements ElementalCombatant, FightHitInterface
{
    use HasFactory;
    use HasLegacyTranslations;

    public array $translatable = ['name', 'description'];

    protected $fillable = [
        'lvl', 'name', 'description', 'image', 'thumbnail', 'hp', 'armor', 'dodge', 'critical', 'min_dmg', 'max_dmg', 'aggression',
        'passive_type', 'passive_value', 'exp', 'min_money', 'max_money', 'attack_type', 'attack_style', 'monster_type', 'magic_attack',
        'magic_power_coefficient', 'magic_resistance', 'is_boss', 'does_not_regenerate_hp', 'is_training_dummy', 'respawn_min_minutes', 'respawn_max_minutes',
        'mute_defeat_announcement', 'element', 'element_power', 'element_resists',
    ];

    protected $attributes = [
        'is_boss' => false,
    ];

    protected $casts = [
        'is_boss' => 'boolean',
        'mute_defeat_announcement' => 'boolean',
        'does_not_regenerate_hp' => 'boolean',
        'is_training_dummy' => 'boolean',
        'attack_type' => MonsterAttackType::class,
        'attack_style' => MonsterAttackStyle::class,
        'monster_type' => MonsterType::class,
        'passive_type' => CombatPassiveType::class,
        'respawn_at' => 'datetime',
        'element' => Element::class,
        'element_power' => 'integer',
        'element_resists' => 'array',
    ];

    protected function thumbnail(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => resolve_storage_image_url($value));
    }

    protected function image(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => resolve_storage_image_url($value));
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'location_has_monsters', 'monster_id', 'location_id')->withPivot('aggression');
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(ShareItem::class, 'monster_has_items', 'monster_id', 'share_item_id')
            ->withPivot('drop_chance', 'min_count', 'max_count');
    }

    public function effects(): BelongsToMany
    {
        return $this->belongsToMany(Effect::class, 'monster_effects')
            ->withPivot(['chance', 'duration_seconds', 'power_percent', 'trigger_on_hit'])
            ->wherePivot('trigger_on_hit', true)
            ->withTimestamps();
    }

    public function mechanics(): HasMany
    {
        return $this->hasMany(BossMechanic::class);
    }

    public function phases(): HasMany
    {
        return $this->hasMany(BossPhase::class)->orderBy('phase_number');
    }

    public function summonPool(): HasMany
    {
        return $this->hasMany(MonsterSummonPool::class, 'monster_id')->with('minionMonster');
    }

    public function movement(): HasOne
    {
        return $this->hasOne(MonsterMovement::class);
    }

    public function getActiveMechanics(): Collection
    {
        return $this->mechanics()
            ->where('is_active', true)
            ->orderBy('priority')
            ->get();
    }

    public function isBoss(): bool
    {
        return $this->is_boss;
    }

    /** Тренировочное чучело: не умирает, не бьёт в ответ, не даёт наград. */
    public function isTrainingDummy(): bool
    {
        return (bool) $this->is_training_dummy;
    }

    /**
     * Планує респаун боса після смерті: now() + рандом(min, max) хвилин.
     * Якщо задано лише min (max порожній) — фіксований респаун.
     */
    public function scheduleRespawn(): void
    {
        $min = $this->respawn_min_minutes ?? 0;
        $max = $this->respawn_max_minutes ?? $min;

        if ($min <= 0 && $max <= 0) {
            return;
        }

        $minutes = $max > $min ? random_int($min, $max) : $min;

        $this->respawn_at = now()->addMinutes($minutes);
        $this->save();
    }

    public function canRespawnNow(): bool
    {
        return $this->respawn_at !== null && $this->respawn_at->isPast();
    }

    public function clearRespawn(): void
    {
        $this->respawn_at = null;
        $this->save();
    }

    public function getDodge(): int
    {
        return $this->dodge;
    }

    public function getCritical(): int
    {
        return $this->critical;
    }

    public function getArmor(): int
    {
        return $this->armor;
    }

    public function getIntelligence(): int
    {
        return 0;
    }

    public function getMagicResistance(): int
    {
        return max(0, (int) $this->magic_resistance);
    }

    public function getMagicAttack(): int
    {
        return max(0, (int) $this->magic_attack);
    }

    public function getMagicDamagePercent(): int
    {
        return 0;
    }

    public function getMagicCriticalChance(): int
    {
        return 0;
    }

    public function usesMagicAttack(): bool
    {
        return ($this->attack_type ?? MonsterAttackType::PHYSICAL)->isMagic();
    }

    /**
     * Класс монстра определяется доминирующей характеристикой.
     * Нормализуем через базовые значения, т.к. у монстров нет первичных стат.
     */
    /**
     * Нормировка вторичных стат монстра к сопоставимым «весам» классов:
     * у монстров нет первичных характеристик, поэтому берём броню/уворот/крит
     * и приводим их к общей шкале (50 брони ≈ 20 уворота ≈ 20 крита).
     */
    private const ARMOR_CLASS_SCALE = 50;

    private const DODGE_CLASS_SCALE = 20;

    private const CRIT_CLASS_SCALE = 20;

    public function getCombatClass(): CombatClass
    {
        $armorScore = $this->armor / self::ARMOR_CLASS_SCALE;
        $dodgeScore = $this->dodge / self::DODGE_CLASS_SCALE;
        $critScore = $this->critical / self::CRIT_CLASS_SCALE;

        return match (true) {
            $armorScore >= $dodgeScore && $armorScore >= $critScore => CombatClass::TANK,
            $dodgeScore >= $critScore => CombatClass::DODGE,
            default => CombatClass::CRIT,
        };
    }

    public function getClassShare(CombatClass $class): float
    {
        $armorScore = $this->armor / self::ARMOR_CLASS_SCALE;
        $dodgeScore = $this->dodge / self::DODGE_CLASS_SCALE;
        $critScore = $this->critical / self::CRIT_CLASS_SCALE;
        $total = max(0.001, $armorScore + $dodgeScore + $critScore);

        return match ($class) {
            CombatClass::TANK => $armorScore / $total,
            CombatClass::DODGE => $dodgeScore / $total,
            CombatClass::CRIT => $critScore / $total,
        };
    }

    public function getCritDamage(): int
    {
        return 150;
    }

    public function getMagicCritDamage(): int
    {
        return 150;
    }

    /** Атакующая стихия монстра; без силы стихия не действует. */
    public function elementAttack(): ?Element
    {
        return $this->element_power > 0 ? $this->element : null;
    }

    public function elementPower(): int
    {
        return $this->elementAttack() === null ? 0 : (int) $this->element_power;
    }

    public function elementResist(Element $element): int
    {
        return (int) (($this->element_resists ?? [])[$element->value] ?? 0);
    }

    public function getLevel(): int
    {
        return max(1, (int) $this->lvl);
    }

    /** Статы, которые растут множителем силы спавна (HP, урон, защита, награда). */
    /** Золото с моба не растёт с силой волны (иначе Колодец даёт слишком много денег) — только опыт. */
    private const POWER_SCALED = ['hp', 'min_dmg', 'max_dmg', 'armor', 'magic_attack', 'magic_resistance', 'exp'];

    /** Статы шанса — растут отдельным, более мягким множителем (шанс считается от разницы статов). */
    private const CHANCE_SCALED = ['dodge', 'critical'];

    /** Множители, если это масштабированная копия для конкретного спавна (бесконечный данж); null — видовая модель. */
    private ?array $spawnScale = null;

    protected static function booted(): void
    {
        static::saving(static function (self $monster): void {
            if ($monster->spawnScale !== null && $monster->isDirty([...self::POWER_SCALED, ...self::CHANCE_SCALED])) {
                throw new \LogicException('Нельзя сохранять масштабированные статы спавна в видовую модель монстра.');
            }
        });
    }

    /**
     * Копия вида с усиленными статами для одного спавна. Оригинал не меняется; масштабированные значения
     * помечены как исходные, поэтому случайный save() копии (например, scheduleRespawn) не запишет их в базу.
     */
    public function scaledCopy(float $power, float $chancePower): self
    {
        $copy = clone $this;
        $attributes = $copy->getAttributes();
        foreach (self::POWER_SCALED as $key) {
            if (isset($attributes[$key])) {
                $attributes[$key] = $key === 'min_dmg' || $key === 'max_dmg'
                    ? round((float) $attributes[$key] * $power, 2)
                    : (int) round((float) $attributes[$key] * $power);
            }
        }
        foreach (self::CHANCE_SCALED as $key) {
            if (isset($attributes[$key])) {
                $attributes[$key] = (int) round((float) $attributes[$key] * $chancePower);
            }
        }
        $copy->setRawAttributes($attributes, true);
        $copy->spawnScale = ['power' => $power, 'chance' => $chancePower];

        return $copy;
    }

    public function spawnPower(): float
    {
        return $this->spawnScale['power'] ?? 1.0;
    }

    // Блок щитом — пока только у игроков; мобы не блокируют
    public function getBlockChance(): int
    {
        return 0;
    }

    public function getBlockFlat(): int
    {
        return 0;
    }

    public function getBlockPercent(): int
    {
        return 0;
    }
}
