<?php

declare(strict_types=1);

namespace App\Modules\Player\Infrastructure\Persistence\Models;

use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkill;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerActiveEffect extends Model
{
    use HasFactory;

    protected $table = 'player_active_effects';

    protected $fillable = [
        'player_id', 'effect_id', 'battle_id', 'type',
        'source_player_id', 'source_magic_skill_id',
        'applied_at', 'last_tick_at', 'next_tick_at', 'expires_at', 'stacks', 'current_value', 'tick_remainder',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
        'last_tick_at' => 'datetime',
        'next_tick_at' => 'datetime',
        'expires_at' => 'datetime',
        'type' => ActiveEffectType::class,
        'stacks' => 'integer',
        'current_value' => 'float',
        'tick_remainder' => 'float',
    ];

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    public function effect(): BelongsTo
    {
        return $this->belongsTo(Effect::class);
    }

    public function sourcePlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'source_player_id');
    }

    public function sourceMagicSkill(): BelongsTo
    {
        return $this->belongsTo(MagicSkill::class, 'source_magic_skill_id');
    }

    public function isStun(): bool
    {
        return $this->type?->isStun() ?? false;
    }

    public function isControl(): bool
    {
        return $this->type?->isControl() ?? false;
    }

    public function isRestriction(): bool
    {
        return $this->type?->isRestriction() ?? false;
    }

    public function isDoT(): bool
    {
        return $this->type?->isDoT() ?? false;
    }

    /**
     * Идентификатор, под которым эффект живёт в клиентском effectsContainer
     * (см. HeroPageViewMapper::mapEffects() и hero.blade.php). Вынесен сюда,
     * чтобы код, снимающий эффект досрочно (не дожидаясь heartbeat), мог
     * сослаться на ту же иконку, не задваивая формат строки.
     */
    public function frontendId(): string
    {
        return ($this->effect?->slug ?? 'effect').'_'.$this->id;
    }
}
