<?php

declare(strict_types=1);

namespace App\Modules\Clan\Domain\Models;

use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Clan extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'news_1', 'news_2', 'news_3', 'icon', 'owner_id', 'lvl', 'experience', 'warehouse_capacity', 'warehouse_level', 'points', 'treasury', 'tax_paid_until', 'tax_penalties_applied_at'];

    protected $casts = [
        'experience' => 'decimal:2',
        'tax_paid_until' => 'datetime',
        'tax_penalties_applied_at' => 'datetime',
    ];

    protected $attributes = [
        'lvl' => 1,
        'warehouse_level' => 1,
    ];

    protected $with = ['owner'];

    public function members(): HasMany
    {
        return $this->hasMany(ClanMember::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function roles(): HasMany
    {
        return $this->hasMany(ClanRole::class)->orderBy('id');
    }

    public function learnedSkills(): HasMany
    {
        return $this->hasMany(ClanLearnedSkill::class);
    }

    public function taxPayments(): HasMany
    {
        return $this->hasMany(ClanTaxPayment::class);
    }

    public function activeQuestProgress(): HasMany
    {
        return $this->hasMany(QuestClanProgress::class)
            ->where('status', QuestPlayerStatus::IN_PROGRESS)
            ->with('objectives.questObjective', 'quest', 'user');
    }

    public function hasPaidTax(?Carbon $at = null): bool
    {
        return $this->tax_paid_until !== null
            && $this->tax_paid_until->isAfter($at ?? now());
    }
}
