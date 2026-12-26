<?php

declare(strict_types=1);

namespace App\Modules\Player\Infrastructure\Persistence\Models;

use App\Modules\Battle\Domain\Enums\CombatClass;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkill;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestPlayer;
use App\Modules\Race\Infrastructure\Persistence\Models\Race;
use App\Modules\Reputation\Infrastructure\Persistence\Models\PlayerReputation;
use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareRecipe;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $hp_now
 * @property int $hp_max
 * @property int $mp_now
 * @property int $mp_max
 * @property int $reputation_rating
 * @property Carbon|null $last_regen_at
 * @property int $fatigue
 * @property Carbon|null $fatigue_updated_at
 * @property Carbon|null $sleep_until
 * @property int|null $regen_hp_start
 * @property int|null $regen_mp_start
 * @property float $experience_multiplier
 * @property-read User $user
 * @property-read Race $race
 * @property-read PlayerEquipment $playerEquip
 * @property-read Collection|PlayerSkill[] $skills
 * @property-read Collection|MagicSkill[] $magicSkills
 * @property-read Collection|PlayerInjury[] $injuries
 * @property-read PlayerInjury|null $latestActiveInjury
 * @property-read Collection|PlayerItemUseLimitState[] $itemUseLimitStates
 * @property-read Collection|QuestPlayer[] $quests
 */
class Player extends Model
{
    use HasFactory;

    public const REGEN_INTERVAL = 5;

    public const FULL_REGEN_TIME = 900;

    /** Секунд на полное восстановление маны (HP — FULL_REGEN_TIME). */
    public const MP_FULL_REGEN_TIME = 420;

    /**
     * Сколько секунд точка отсчёта регенерации может «тянуться» через изменения HP/MP.
     * Дольше — отсчёт начинается заново (накопленное при этом всё равно начисляется).
     */
    public const REGEN_CARRY_OVER_WINDOW = 600;

    private bool $savingRegenerationProgress = false;

    protected $casts = [
        'experience_multiplier' => 'float',
        'last_regen_at' => 'datetime',
        'fatigue' => 'integer',
        'fatigue_updated_at' => 'datetime',
        'sleep_until' => 'datetime',
        'regen_hp_start' => 'integer',
        'regen_mp_start' => 'integer',
        'reputation_rating' => 'integer',
    ];

    protected $attributes = [
        'experience_multiplier' => 1.0,
        'reputation_rating' => 0,
    ];

    protected static function booted(): void
    {
        static::saving(function (self $player): void {
            if ($player->savingRegenerationProgress
                || ! $player->hasRegenerationBaselineColumns()
                || ! $player->isDirty(['hp_now', 'mp_now', 'hp_max', 'mp_max'])) {
                return;
            }

            $player->carryOverRegeneration();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function race(): BelongsTo
    {
        return $this->belongsTo(Race::class, 'race_id');
    }

    public function playerEquip(): HasOne
    {
        return $this->hasOne(PlayerEquipment::class, 'player_id');
    }

    public function artifacts(): HasMany
    {
        return $this->hasMany(PlayerArtifact::class, 'player_id')->with('item.itemInfo.stats');
    }

    /** @return Collection<int, PlayerArtifact> */
    public function artifactsByRarity(): Collection
    {
        $rarityOrder = array_flip(array_map(static fn (ItemRarity $rarity): string => $rarity->value, ItemRarity::cases()));

        return $this->artifacts->sortBy(static fn (PlayerArtifact $artifact): array => [
            $rarityOrder[$artifact->item?->itemInfo?->rarity?->value ?? ''] ?? PHP_INT_MAX,
            (int) $artifact->id,
        ])->values();
    }

    public function souvenirs(): HasMany
    {
        return $this->hasMany(PlayerSouvenir::class, 'player_id')->with('item.itemInfo.stats')->orderBy('id');
    }

    public function skills(): HasMany
    {
        return $this->hasMany(PlayerSkill::class, 'player_id')->with('skill');
    }

    public function injuries(): HasMany
    {
        return $this->hasMany(PlayerInjury::class, 'player_id');
    }

    public function latestActiveInjury(): HasOne
    {
        return $this->hasOne(PlayerInjury::class, 'player_id')->active()->latest('expires_at');
    }

    public function itemUseLimitStates(): HasMany
    {
        return $this->hasMany(PlayerItemUseLimitState::class, 'player_id');
    }

    public function magicSkills()
    {
        return $this->belongsToMany(MagicSkill::class, 'player_magic_skills')->with('skillEffects')
            ->withPivot(['cooldown_end_at', 'is_equipped', 'sort_order'])
            ->orderByPivot('sort_order');
    }

    public function recipes()
    {
        return $this->belongsToMany(ShareRecipe::class, 'player_recipes')->withTimestamps();
    }

    public function activeMagicSkills()
    {
        return $this->magicSkills()->where('is_passive', false)->wherePivot('is_equipped', true);
    }

    public function quests(): HasMany
    {
        return $this->hasMany(QuestPlayer::class, 'player_id')->with('quest');
    }

    public function hotbarSlots(): HasMany
    {
        return $this->hasMany(PlayerSlot::class, 'player_id')->orderBy('slot_number');
    }

    public function reputations(): HasMany
    {
        return $this->hasMany(PlayerReputation::class, 'player_id');
    }

    public function questsInProgress(): HasMany
    {
        return $this->hasMany(QuestPlayer::class, 'player_id')
            ->where(['status' => QuestPlayerStatus::IN_PROGRESS])
            ->with('quest');
    }

    public function getLeftHandMinDmg(): int
    {
        return $this->min_dmg;
    }

    public function getLeftHandMaxDmg(): int
    {
        return $this->max_dmg;
    }

    public function getRightHandMinDmg(): int
    {
        return $this->min_dmg;
    }

    public function getRightHandMaxDmg(): int
    {
        return $this->max_dmg;
    }

    public function getHpMax(): int
    {
        return $this->hp_max;
    }

    public function getMpMax(): int
    {
        return $this->mp_max;
    }

    public function getStrength()
    {
        return floor($this->strength);
    }

    public function getInt()
    {
        return floor($this->intuition);
    }

    public function getAgility()
    {
        return floor($this->agility);
    }

    public function getMud()
    {
        return floor($this->wisdom);
    }

    public function getIntelligence()
    {
        return floor($this->intelligence);
    }

    public function getEndurance()
    {
        return floor($this->endurance);
    }

    public function getCombatClass(): CombatClass
    {
        $str = (float) $this->strength;
        $agil = (float) $this->agility;
        $int = (float) $this->intuition;

        return match (true) {
            $str >= $agil && $str >= $int => CombatClass::TANK,
            $agil >= $int => CombatClass::DODGE,
            default => CombatClass::CRIT,
        };
    }

    public function getFreeStats(): int
    {
        return $this->free_stats;
    }

    public function getPercentExp()
    {
        if ($this->exp_diff <= 0) {
            return 0;
        }

        $expGive = $this->exp - ($this->exp_up - $this->exp_diff);

        return min(max(round($expGive * 100 / $this->exp_diff, 2), 0), 100);
    }

    public function getPercentHp()
    {
        return round($this->hp_now * 100 / $this->hp_max);
    }

    public function getPercentMp()
    {
        return $this->mp_max === 0 ? 100 : round($this->mp_now * 100 / $this->mp_max);
    }

    public function getSumStats()
    {
        return $this->getStrength() + $this->getInt() + $this->getAgility() + $this->getMud() + $this->getIntelligence();
    }

    public function hasEquippedMagicSkill(): bool
    {
        return $this->magicSkills()
            ->wherePivot('is_equipped', true)
            ->exists();
    }

    public function changeHp(int $amount, ?int $cap = null): void
    {
        $cap = $cap ?? $this->hp_max;
        $this->hp_now = max(0, min($cap, $this->hp_now + $amount));
        $this->save();
    }

    public function changeMp(int $amount, ?int $cap = null): void
    {
        $cap = $cap ?? $this->mp_max;
        $this->mp_now = max(0, min($cap, $this->mp_now + $amount));
        $this->save();
    }

    /**
     * @param  float  $speed  множитель скорости регенерации (погода «Зной» — 0.5); 1.0 — обычная
     */
    public function regenerate(?int $hpMax = null, ?int $mpMax = null, float $speed = 1.0): void
    {
        $hpMax = $hpMax ?? $this->hp_max;
        $mpMax = $mpMax ?? $this->mp_max;
        $now = Carbon::now();

        if (! $this->hasRegenerationBaselineColumns()) {
            $this->regenerateLegacy($hpMax, $mpMax, $now);

            return;
        }

        $baselineInitialized = false;
        if ($this->last_regen_at === null) {
            $this->last_regen_at = $now;
            $baselineInitialized = true;
        }
        if ($this->regen_hp_start === null) {
            $this->regen_hp_start = (int) $this->hp_now;
            $baselineInitialized = true;
        }
        if ($this->regen_mp_start === null) {
            $this->regen_mp_start = (int) $this->mp_now;
            $baselineInitialized = true;
        }

        $speed = max(0.05, $speed);
        $this->rememberRegenerationSpeed($speed);
        $hpFullTime = self::FULL_REGEN_TIME / $speed;
        $mpFullTime = self::MP_FULL_REGEN_TIME / $speed;
        $elapsedSeconds = max(0, (int) $this->last_regen_at->diffInSeconds($now, false));
        $hpNow = min($hpMax, (int) $this->regen_hp_start + (int) floor($hpMax * $elapsedSeconds / $hpFullTime));
        $mpNow = min($mpMax, (int) $this->regen_mp_start + (int) floor($mpMax * $elapsedSeconds / $mpFullTime));

        // Скорость сменилась посреди отсчёта (начался зной): пересчёт от старой точки дал бы меньше,
        // чем уже восстановлено. Не отнимаем HP/MP, а начинаем новый отсчёт с текущих значений.
        if ($hpNow < (int) $this->hp_now || $mpNow < (int) $this->mp_now) {
            $this->restartRegenerationBaseline($now);
            $this->saveRegenerationProgress();

            return;
        }

        if (! $baselineInitialized && $hpNow === (int) $this->hp_now && $mpNow === (int) $this->mp_now) {
            return;
        }

        $this->hp_now = $hpNow;
        $this->mp_now = $mpNow;
        $this->saveRegenerationProgress();
    }

    /**
     * HP/MP меняются не регенерацией (удар моба, каст, банка). Раньше это просто начинало отсчёт заново:
     * накопленное с последнего тика сгорало, а в бою удары идут чаще тика (5 сек) — реген не шёл вовсе.
     * Теперь накопленное начисляется, а точка отсчёта остаётся: сдвигается только старт, и дробный
     * прогресс тоже не теряется.
     */
    private function carryOverRegeneration(): void
    {
        $now = Carbon::now();
        $sheet = $this->exists ? app(PlayerStatService::class)->cachedSheet($this) : null;
        if (! $this->exists
            || $this->getOriginal('last_regen_at') === null
            || $this->getOriginal('regen_hp_start') === null
            || $this->getOriginal('regen_mp_start') === null
            // Значение ниже старта отсчёта регеном не получить — его поменяли мимо модели (админка, SQL):
            // отсчёт не совпадает с реальностью, начислять по нему нельзя.
            || (int) $this->getOriginal('hp_now') < (int) $this->getOriginal('regen_hp_start')
            || (int) $this->getOriginal('mp_now') < (int) $this->getOriginal('regen_mp_start')) {
            $this->restartRegenerationBaseline($now);

            return;
        }

        $anchor = Carbon::parse($this->getOriginal('last_regen_at'));
        $elapsed = max(0, (int) $anchor->diffInSeconds($now, false));
        $hpMax = $sheet?->getHpMax() ?? (int) $this->getOriginal('hp_max');
        $mpMax = $sheet?->getMpMax() ?? (int) $this->getOriginal('mp_max');
        $speed = $this->lastRegenerationSpeed();
        $hpGained = (int) floor($hpMax * $elapsed * $speed / self::FULL_REGEN_TIME);
        $mpGained = (int) floor($mpMax * $elapsed * $speed / self::MP_FULL_REGEN_TIME);

        if ((int) $this->getOriginal('hp_now') > 0 && (int) $this->hp_now > 0) {
            $this->hp_now = $this->withPendingRegeneration('hp_now', (int) $this->getOriginal('regen_hp_start') + $hpGained, $hpMax);
        }
        $this->mp_now = $this->withPendingRegeneration('mp_now', (int) $this->getOriginal('regen_mp_start') + $mpGained, $mpMax);

        // Точку отсчёта держим, только если формула дальше считается с тем же максимумом и скоростью,
        // с какими посчитана сейчас: иначе следующий тик дал бы скачок. В остальных случаях — новый отсчёт.
        $keepAnchor = $sheet !== null
            && $elapsed < self::REGEN_CARRY_OVER_WINDOW
            && ! $this->isDirty(['hp_max', 'mp_max', 'last_regen_at', 'regen_hp_start', 'regen_mp_start']);
        if (! $keepAnchor) {
            $this->restartRegenerationBaseline($now);

            return;
        }

        $this->last_regen_at = $anchor;
        $this->regen_hp_start = (int) $this->hp_now - $hpGained;
        $this->regen_mp_start = (int) $this->mp_now - $mpGained;
    }

    /**
     * Скорость регенерации (зной — 0.5) знает только тик сервера: запоминаем её ненадолго, чтобы
     * начисление при ударе/касте шло с той же скоростью. Обычная скорость в кэш не пишется (и стирается, когда зной кончился).
     */
    private function rememberRegenerationSpeed(float $speed): void
    {
        if ($speed !== 1.0) {
            Cache::put($this->regenerationSpeedKey(), $speed, now()->addSeconds(self::REGEN_INTERVAL * 6));
        } elseif (Cache::has($this->regenerationSpeedKey())) {
            Cache::forget($this->regenerationSpeedKey());
        }
    }

    private function lastRegenerationSpeed(): float
    {
        return max(0.05, (float) Cache::get($this->regenerationSpeedKey(), 1.0));
    }

    private function regenerationSpeedKey(): string
    {
        return 'player:regen-speed:'.$this->getKey();
    }

    /** Новое значение + то, что успело восстановиться с последнего тика, но ещё не записано. */
    private function withPendingRegeneration(string $attribute, int $regenerated, int $max): int
    {
        $current = (int) $this->getAttribute($attribute);
        $pending = min($max, $regenerated) - (int) $this->getOriginal($attribute);

        return $pending > 0 ? min(max($current, $max), $current + $pending) : $current;
    }

    public function restartRegenerationBaseline(?Carbon $startedAt = null): void
    {
        if (! $this->hasRegenerationBaselineColumns()) {
            return;
        }

        $this->last_regen_at = $startedAt ?? Carbon::now();
        $this->regen_hp_start = (int) $this->hp_now;
        $this->regen_mp_start = (int) $this->mp_now;
    }

    private function hasRegenerationBaselineColumns(): bool
    {
        return array_key_exists('regen_hp_start', $this->attributes)
            && array_key_exists('regen_mp_start', $this->attributes);
    }

    private function saveRegenerationProgress(): void
    {
        $this->savingRegenerationProgress = true;

        try {
            $this->save();
        } finally {
            $this->savingRegenerationProgress = false;
        }
    }

    private function regenerateLegacy(int $hpMax, int $mpMax, Carbon $now): void
    {
        if (! $this->last_regen_at) {
            $this->last_regen_at = $now;
            $this->save();

            return;
        }

        $seconds = (int) $this->last_regen_at->diffInSeconds($now);
        $ticks = intdiv($seconds, self::REGEN_INTERVAL);
        if ($ticks <= 0) {
            return;
        }

        $this->hp_now = min($hpMax, (int) floor($this->hp_now + ($hpMax * $ticks * self::REGEN_INTERVAL / self::FULL_REGEN_TIME)));
        $this->mp_now = min($mpMax, (int) floor($this->mp_now + ($mpMax * $ticks * self::REGEN_INTERVAL / self::MP_FULL_REGEN_TIME)));
        $this->last_regen_at = $this->last_regen_at->addSeconds($ticks * self::REGEN_INTERVAL);
        $this->save();
    }
}
