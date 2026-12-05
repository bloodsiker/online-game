<?php

declare(strict_types=1);

namespace App\Modules\Npc\Infrastructure\Persistence\Models;

use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Trade\Infrastructure\Persistence\Models\TradePost;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Npc extends Model
{
    use HasFactory;
    use HasLegacyTranslations;

    public array $translatable = ['name', 'description'];

    protected $fillable = ['name', 'description', 'image', 'thumbnail', 'location_id', 'hide_location', 'is_active'];

    protected $casts = [
        'hide_location' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Npc $npc): void {
            $npc->uuid ??= (string) Str::uuid();
        });
    }

    protected function thumbnail(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => resolve_storage_image_url($value));
    }

    protected function image(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => resolve_storage_image_url($value));
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function movement(): HasOne
    {
        return $this->hasOne(NpcMovement::class);
    }

    public function activeTradePost(): HasOne
    {
        return $this->hasOne(TradePost::class, 'npc_id')->where('is_active', true);
    }

    public function startQuests(): HasMany
    {
        return $this->hasMany(Quest::class, 'start_npc_id');
    }

    public function completeQuests(): HasMany
    {
        return $this->hasMany(Quest::class, 'complete_npc_id');
    }

    public function structures(): HasMany
    {
        return $this->hasMany(Structure::class, 'npc_id')->where('structures.is_active', true)->with(['actions']);
    }

    public function dialogueNodes(): HasMany
    {
        return $this->hasMany(NpcDialogueNode::class, 'npc_id')->orderBy('sort_order')->orderBy('id');
    }

    public function activeDialogueNodes(): HasMany
    {
        return $this->dialogueNodes()->where('is_active', true);
    }
}
