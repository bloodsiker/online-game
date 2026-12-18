<?php

declare(strict_types=1);

namespace App\Modules\User\Infrastructure\Persistence\Models;

use App\Modules\Auth\Application\Notifications\GameEmailVerificationNotification;
use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Backpack\Domain\Models\BackpackEntry;
use App\Modules\Clan\Domain\Models\ClanMember;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Moderation\Domain\Enums\CommunicationScope;
use App\Modules\Moderation\Domain\Models\UserCommunicationMute;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Premium\Domain\Enums\PremiumBonus;
use App\Modules\Share\Domain\Enums\ShareItemStatType;
use App\Modules\Structure\Prison\Infrastructure\Persistence\Models\PlayerDetention;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property string $name
 * @property string $email
 * @property int $player_id
 * @property int $location_id
 * @property int $prev_location_id
 * @property bool $is_admin
 * @property Carbon|null $last_online_at
 * @property string $email_verified_at
 * @property string $password
 * @property string $remember_token
 * @property int $money
 * @property int $diamond
 * @property int $bank_balance
 * @property string|null $bank_account
 * @property int $warehouse_count
 * @property int $bag_count
 * @property int $slot_count
 * @property-read Collection|Backpack[] $backpack
 * @property-read Location $currentLocation
 * @property-read Location $prevLocation
 * @property-read Player $player
 * @property-read ClanMember|null $clanMembership
 * @property-read Collection|UserCommunicationMute[] $communicationMutes
 * @property-read UserCommunicationMute|null $activeChatMute
 * @property-read PlayerDetention|null $activeDetention
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory;
    use Notifiable;

    public const LOCATION_PRESENCE_SECONDS = 10 * 24 * 60 * 60;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'location_id',
        'prev_location_id',
        'last_online_at',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'active_login_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_online_at' => 'datetime',
            'afk_since' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected $with = ['player'];

    protected $attributes = [
        'is_admin' => false,
        'warehouse_count' => 50,
        'bag_count' => 25,
        'slot_count' => 3,
    ];

    public function backpack(): BelongsToMany
    {
        return $this->belongsToMany(Backpack::class, 'backpacks', 'user_id', 'item_id')
            ->using(BackpackEntry::class)->withPivot('equipped');
    }

    public function currentLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function locationPresenceExpiresAt(): ?int
    {
        return $this->last_online_at === null ? null : $this->last_online_at->timestamp + self::LOCATION_PRESENCE_SECONDS;
    }

    public function prevLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'prev_location_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id')->with(['race']);
    }

    public function clanMembership(): HasOne
    {
        return $this->hasOne(ClanMember::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new GameEmailVerificationNotification)->locale(app()->getLocale()));
    }

    public function communicationMutes(): HasMany
    {
        return $this->hasMany(UserCommunicationMute::class);
    }

    public function activeChatMute(): HasOne
    {
        return $this->hasOne(UserCommunicationMute::class)
            ->where('scope', CommunicationScope::Chat)
            ->active()
            ->latest('expires_at');
    }

    public function activeDetention(): HasOne
    {
        return $this->hasOne(PlayerDetention::class)->active()->latest('id');
    }

    public function getBagCount(): int
    {
        $playerEquip = $this->player->playerEquip;
        $bags = collect([
            $playerEquip->bagFirstSlot,
            $playerEquip->bagSecondSlot,
        ])->filter();

        $extraSlots = $bags->sum(function ($bag) {
            $own = $bag->itemInfo
                ->stats
                ->where('stat_type', ShareItemStatType::BAG_SLOT)
                ->sum('value');

            // «Руна вместимости», вплавленная в сумку
            $fromRunes = $bag->runes->sum(fn ($rune): int => (int) collect($rune->stats ?? [])
                ->where('type', ShareItemStatType::BAG_SLOT->value)
                ->sum('value'));

            return $own + $fromRunes;
        });

        $premiumSlots = app(PremiumBonusService::class)
            ->value($this->id, PremiumBonus::BAG_SLOTS);

        return $this->bag_count + $extraSlots + (int) $premiumSlots;
    }
}
