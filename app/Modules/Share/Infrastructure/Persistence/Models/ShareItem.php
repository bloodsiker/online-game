<?php

declare(strict_types=1);

namespace App\Modules\Share\Infrastructure\Persistence\Models;

use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\Item\Infrastructure\Persistence\Models\ShareItemInstantReward;
use App\Modules\Item\Infrastructure\Persistence\Models\ShareItemLockConfig;
use App\Modules\Item\Infrastructure\Persistence\Models\ShareItemLockpickConfig;
use App\Modules\Location\Infrastructure\Persistence\Models\MapGatheringResource;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkillBook;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Share\Domain\Enums\CombatPassiveType;
use App\Modules\Share\Domain\Enums\Element;
use App\Modules\Share\Domain\Enums\ItemEffectGroup;
use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Domain\Enums\ShareItemSlot;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use App\Modules\Structure\Blacksmith\Domain\Enums\RuneRarity;
use App\Modules\Structure\Blacksmith\Domain\Enums\RuneTarget;
use App\Modules\Structure\Blacksmith\Domain\Enums\UpgradeScrollType;
use App\Modules\Structure\Blacksmith\Infrastructure\Persistence\ArtifactUpgradeConfig;
use App\Modules\TreasureHunt\Infrastructure\Persistence\Models\TreasureMapConfig;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property ShareItemType $type
 * @property string $name
 * @property string|null $description
 * @property string|null $image
 * @property string|null $transparent_image
 * @property int $is_two_hand
 * @property int $count_use
 * @property int|null $max_drop_level_difference Maximum level the player can exceed the monster by for this item to drop.
 * @property int|null $expire
 * @property bool $is_active
 * @property bool $is_sell
 * @property bool $is_give
 * @property bool $is_droppable
 * @property bool $is_stackable
 * @property bool $is_slot_usable
 * @property bool $is_use Показывать пункт «Использовать» независимо от типа предмета — фолбэк для типов вроде misc, не входящих в белый список usable-типов на клиенте.
 * @property bool $is_weight
 * @property int $price
 * @property string $diamond_price
 * @property int $break_crystal
 * @property UpgradeScrollType|null $upgrade_scroll_type
 * @property array|null $gem_stats
 * @property RuneRarity|null $rune_rarity
 * @property array|null $rune_stat_pool
 * @property RuneTarget|null $rune_target null/default в БД — 'equipment'
 * @property CombatPassiveType|null $innate_passive_type Встроенная пассивка (для оружия/брони без руны), см. PlayerRunePassiveService
 * @property int|null $innate_passive_value
 * @property int|null $required_active_effect_id Предмет выпадает с монстра только если у игрока активен этот эффект, см. DropService
 * @property bool $drop_direct_to_backpack Выпадает прямо в рюкзак, минуя землю локации
 * @property ItemRarity $rarity
 * @property int|null $upgrade_to_share_item_id
 * @property int $upgrade_gold_cost
 * @property ShareItemSlot|null $slot
 * @property int|null $skill_id
 * @property int|null $skill_lvl
 * @property int|null $skill_exp
 * @property int|null $gathering_time_seconds
 * @property int|null $gathering_respawn_seconds
 * @property-read ShareItemLockConfig|null $lockConfig
 * @property-read ShareItemLockpickConfig|null $lockpickConfig
 * @property-read ShareItemInstantReward|null $instantReward
 * @property string|null $tool_family
 * @property int $gathering_speed_bonus_percent
 * @property int $gathering_double_chance_percent
 * @property string|null $gathering_tool_family
 * @property-read Skill|null $skill
 * @property-read Collection|ShareItemEffect[] $effects
 * @property-read Collection|ShareItemBuff[] $buffs
 * @property-read Collection|ShareItemDebuff[] $debuffs
 * @property-read ShareItemUseLimit|null $useLimit
 * @property-read Collection|ShareItemStat[] $stats
 * @property-read Collection|ShareItemRequirement[] $requirements
 */
class ShareItem extends Model
{
    public function artifactUpgradeConfig(): HasOne
    {
        return $this->hasOne(ArtifactUpgradeConfig::class);
    }

    use HasLegacyTranslations;

    public array $translatable = ['name', 'description'];

    /** Единственное место для дефолтной иконки — если у предмета нет своей картинки. Замена картинки — правка только здесь. */
    public const DEFAULT_IMAGE = '/img/bg/empty_slot.gif';

    public function scopeByGroup($query, string $group)
    {
        return $query->whereIn('type', ShareItemType::values(ShareItemType::group($group)));
    }

    protected function image(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value !== null && $value !== '' ? resolve_storage_image_url($value) : self::DEFAULT_IMAGE,
        );
    }

    protected function transparentImage(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value !== null && $value !== '' ? resolve_storage_image_url($value) : null,
        );
    }

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            if ($item->type === ShareItemType::COMBO_CUBE) {
                $item->is_use = false;
                $item->is_slot_usable = false;
                $item->is_stackable = false;
                $item->slot = null;
                $item->count_use = 0;
            }
            if ($item->type === ShareItemType::TRADE_GOODS) {
                foreach (['is_sell', 'is_give', 'is_droppable', 'is_auction_sellable', 'is_clan_warehouse_allowed', 'is_warehouse_allowed', 'is_use', 'is_slot_usable', 'is_weight'] as $flag) {
                    $item->$flag = false;
                }
                $item->is_stackable = true;
            }
            if ($item->type === ShareItemType::CONTAINER) {
                // Передача игроку и клановый склад разрешены: содержимое едет вместе с контейнером
                // (см. ItemContainerEntry::contentsAllow()).
                foreach (['is_sell', 'is_droppable', 'is_auction_sellable', 'is_use', 'is_slot_usable', 'is_stackable'] as $flag) {
                    $item->$flag = false;
                }
                $item->expire = null;
                $item->slot = null;
                $item->count_use = 0;
            }
        });
    }

    protected $attributes = [
        'count_use' => 0,
        'is_active' => true,
        'is_sell' => true,
        'is_auction_sellable' => false,
        'is_give' => true,
        'is_clan_warehouse_allowed' => true,
        'is_warehouse_allowed' => true,
        'is_droppable' => true,
        'is_stackable' => false,
        'is_slot_usable' => false,
        'is_use' => false,
        'is_weight' => true,
        'break_crystal' => 0,
        'price' => 0,
    ];

    protected $casts = [
        'diamond_price' => 'decimal:2',
        'is_slot_usable' => 'boolean',
        'is_use' => 'boolean',
        'is_weight' => 'boolean',
        'is_sell' => 'boolean',
        'is_give' => 'boolean',
        'is_clan_warehouse_allowed' => 'boolean',
        'is_warehouse_allowed' => 'boolean',
        'is_droppable' => 'boolean',
        'is_stackable' => 'boolean',
        'is_active' => 'boolean',
        'expire' => 'integer',
        'container_capacity' => 'integer',
        'container_allowed_types' => 'array',
        'type' => ShareItemType::class,
        'slot' => ShareItemSlot::class,
        'upgrade_scroll_type' => UpgradeScrollType::class,
        'gem_stats' => 'array',
        'rune_rarity' => RuneRarity::class,
        'rune_stat_pool' => 'array',
        'rune_target' => RuneTarget::class,
        'innate_passive_type' => CombatPassiveType::class,
        'rarity' => ItemRarity::class,
        'effect_group' => ItemEffectGroup::class,
        'element' => Element::class,
        'gathering_time_seconds' => 'integer',
        'gathering_respawn_seconds' => 'integer',
        'gathering_speed_bonus_percent' => 'integer',
        'gathering_double_chance_percent' => 'integer',
        'upgrade_gold_cost' => 'integer',
        'drop_direct_to_backpack' => 'boolean',
        'quiver_capacity' => 'integer',
    ];

    protected $fillable = ['name', 'description', 'is_two_hand', 'type', 'image', 'skill_id', 'skill_lvl', 'skill_exp'];

    public function recipe(): HasOne
    {
        return $this->hasOne(ShareRecipe::class, 'share_item_id');
    }

    /** Эффект, при активности которого у игрока этот предмет может выпасть с монстра (см. DropService). */
    public function requiredActiveEffect(): BelongsTo
    {
        return $this->belongsTo(Effect::class, 'required_active_effect_id');
    }

    public function lockConfig(): HasOne
    {
        return $this->hasOne(ShareItemLockConfig::class);
    }

    public function treasureMapConfig(): HasOne
    {
        return $this->hasOne(TreasureMapConfig::class);
    }

    public function lockpickConfig(): HasOne
    {
        return $this->hasOne(ShareItemLockpickConfig::class);
    }

    public function instantReward(): HasOne
    {
        return $this->hasOne(ShareItemInstantReward::class);
    }

    public function magicSkillBook(): HasOne
    {
        return $this->hasOne(MagicSkillBook::class, 'share_item_id');
    }

    public function mapGatheringResources(): HasMany
    {
        return $this->hasMany(MapGatheringResource::class);
    }

    public function skill(): ?BelongsTo
    {
        return $this->belongsTo(Skill::class, 'skill_id');
    }

    /** Предмет, в который превращается экземпляр при апгрейде редкости. */
    public function rarityUpgradeTarget(): BelongsTo
    {
        return $this->belongsTo(self::class, 'upgrade_to_share_item_id');
    }

    /** Материалы, дополнительно требуемые для апгрейда этого предмета. */
    public function rarityUpgradeMaterials(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'share_item_upgrade_materials',
            'share_item_id',
            'required_share_item_id',
        )->withPivot('count')->withTimestamps();
    }

    public function effects(): HasMany
    {
        return $this->hasMany(ShareItemEffect::class);
    }

    public function buffs(): HasMany
    {
        return $this->hasMany(ShareItemBuff::class);
    }

    public function useLimit(): HasOne
    {
        return $this->hasOne(ShareItemUseLimit::class);
    }

    public function debuffs(): HasMany
    {
        return $this->hasMany(ShareItemDebuff::class);
    }

    public function stats(): HasMany
    {
        return $this->hasMany(ShareItemStat::class);
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(ShareItemRequirement::class)->with('skill');
    }

    public function monsters()
    {
        return $this->belongsToMany(Monster::class, 'monster_has_items', 'share_item_id', 'monster_id')
            ->withPivot(['min_count', 'max_count', 'drop_chance']);
    }

    public function itemHasItems(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'share_item_has_items', 'parent_item_id', 'share_item_id')
            ->withPivot(['min_count', 'max_count', 'drop_chance']);
    }

    public function getTypeName(): string
    {
        return $this->type->label();
    }

    public function getCountItemPerRecipe(array $items)
    {
        foreach ($items as $item) {
            if ($this->id == $item['id']) {
                return $item['count'];
            }
        }

        return 0;
    }

    public function groundExpiresAt(): ?Carbon
    {
        return $this->expire === null
            ? null
            : now()->addMinutes($this->expire);
    }
}
