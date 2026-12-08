<?php

declare(strict_types=1);

namespace App\Modules\Structure\Infrastructure\Persistence\Models;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Influence\Infrastructure\Persistence\Models\InfluenceShopSection;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Npc\Infrastructure\Persistence\Models\Npc;
use App\Modules\Reputation\Infrastructure\Persistence\Models\Reputation;
use App\Modules\Share\Infrastructure\Localization\HasLegacyTranslations;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareAction;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareStructureCategory;
use App\Modules\Structure\Exchange\Infrastructure\Persistence\Models\Exchange;
use App\Modules\Structure\Shop\Infrastructure\Persistence\Models\ShopItem;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseNetwork;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Structure extends Model
{
    public function warehouseNetwork(): BelongsTo
    {
        return $this->belongsTo(WarehouseNetwork::class);
    }

    use HasFactory, HasLegacyTranslations;

    public $translatable = ['name', 'description'];

    protected $casts = ['is_active' => 'boolean'];

    public const TYPE_SHOP = 'shop';

    public const TYPE_BARTER_SHOP = 'barter_shop';

    public const TYPE_AUCTION = 'auction';

    public const TYPE_HEAL = 'heal';

    public const TYPE_WAREHOUSE = 'warehouse';

    public const TYPE_CLAN_WAREHOUSE = 'clan_warehouse';

    public const TYPE_BANK = 'bank';

    public const TYPE_CLAN_BANK = 'clan_bank';

    public const TYPE_BLACKSMITH = 'blacksmith';

    public const TYPE_WORKSHOP = 'workshop';

    public const TYPE_TOOL_WORKSHOP = 'tool_workshop';

    public const TYPE_EXCHANGE = 'exchange';

    public const TYPE_AUCTION_EXCHANGE = 'auction_exchange';

    public const TYPE_REPUTATION_EXCHANGE = 'reputation_exchange';

    public const TYPE_CLAN_SKILL_HALL = 'clan_skill_hall';

    public const TYPE_CLAN_BOSS = 'clan_boss';

    public const TYPE_PRISON = 'prison';

    public const TYPE_MAGE_TOWER = 'mage_tower';

    public const TYPE_MAGE_TRAINER = 'mage_trainer';

    public const TYPE_HOLIDAY_GIFTS = 'holiday_gifts';

    public const TYPE_DUNGEON_ENTRANCE = 'dungeon_entrance';

    public const TYPES = [
        self::TYPE_SHOP => 'Магазин',
        self::TYPE_BARTER_SHOP => 'Бартерный магазин',
        self::TYPE_AUCTION => 'Аукцион',
        self::TYPE_HEAL => 'Восстановление',
        self::TYPE_WAREHOUSE => 'Хранилище',
        self::TYPE_CLAN_WAREHOUSE => 'Клановое хранилище',
        self::TYPE_BANK => 'Банк',
        self::TYPE_CLAN_BANK => 'Клановая казна',
        self::TYPE_BLACKSMITH => 'Кузня',
        self::TYPE_WORKSHOP => 'Мастерской дом',
        self::TYPE_TOOL_WORKSHOP => 'Мастерская инструментов',
        self::TYPE_EXCHANGE => 'Обмен',
        self::TYPE_AUCTION_EXCHANGE => 'Биржа',
        self::TYPE_REPUTATION_EXCHANGE => 'Обмен на репутацию',
        self::TYPE_CLAN_SKILL_HALL => 'Зал клановых наставлений',
        self::TYPE_CLAN_BOSS => 'Логово кланового босса',
        self::TYPE_PRISON => 'Темница',
        self::TYPE_MAGE_TOWER => 'Башня магов',
        self::TYPE_MAGE_TRAINER => 'Наставник магии',
        self::TYPE_HOLIDAY_GIFTS => 'Праздничные подарки',
        self::TYPE_DUNGEON_ENTRANCE => 'Вход в данж',
    ];

    protected $with = ['location'];

    protected $attributes = [
        'type' => self::TYPE_SHOP,
    ];

    protected function image(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => resolve_storage_image_url($value));
    }

    public function reputation(): BelongsTo
    {
        return $this->belongsTo(Reputation::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function npc(): BelongsTo
    {
        return $this->belongsTo(Npc::class, 'npc_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ShareStructureCategory::class, 'shop_categories', 'structure_id', 'share_structure_category_id');
    }

    public function shopItems(): HasMany
    {
        return $this->hasMany(ShopItem::class);
    }

    public function influenceShopSections(): HasMany
    {
        return $this->hasMany(InfluenceShopSection::class);
    }

    public function isInfluenceShop(): bool
    {
        return $this->relationLoaded('influenceShopSections')
            ? $this->influenceShopSections->isNotEmpty()
            : $this->influenceShopSections()->where('is_active', true)->exists();
    }

    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(
            ShareItem::class,
            ShopItem::class,
            'structure_id',
            'id',
            'id',
            'share_item_id'
        );
    }

    public function exchangeItems(): HasMany
    {
        return $this->hasMany(Exchange::class);
    }

    public function actions(): BelongsToMany
    {
        return $this->belongsToMany(ShareAction::class, 'structure_actions', 'structure_id', 'share_action_id')->withPivot('is_active');
    }

    public function getTypeName(): string
    {
        if (array_key_exists($this->type, self::TYPES)) {
            return self::TYPES[$this->type];
        }

        return $this->type;
    }

    public function isShop(): bool
    {
        return $this->type === self::TYPE_SHOP;
    }

    public function isBarterShop(): bool
    {
        return $this->type === self::TYPE_BARTER_SHOP;
    }

    public function isExchange(): bool
    {
        return $this->type === self::TYPE_EXCHANGE;
    }

    public function isAuction(): bool
    {
        return $this->type === self::TYPE_AUCTION;
    }

    public function isAuctionExchange(): bool
    {
        return $this->type === self::TYPE_AUCTION_EXCHANGE;
    }

    public function isHeal(): bool
    {
        return $this->type === self::TYPE_HEAL;
    }

    public function isWarehouse(): bool
    {
        return $this->type === self::TYPE_WAREHOUSE;
    }

    public function isClanWarehouse(): bool
    {
        return $this->type === self::TYPE_CLAN_WAREHOUSE;
    }

    public function isBlacksmith(): bool
    {
        return $this->type === self::TYPE_BLACKSMITH;
    }

    public function isWorkshop(): bool
    {
        return $this->type === self::TYPE_WORKSHOP;
    }

    public function isToolWorkshop(): bool
    {
        return $this->type === self::TYPE_TOOL_WORKSHOP;
    }

    public function isBank(): bool
    {
        return $this->type === self::TYPE_BANK;
    }

    public function isClanBank(): bool
    {
        return $this->type === self::TYPE_CLAN_BANK;
    }

    public function isClanSkillHall(): bool
    {
        return $this->type === self::TYPE_CLAN_SKILL_HALL;
    }

    public function isClanBoss(): bool
    {
        return $this->type === self::TYPE_CLAN_BOSS;
    }

    public function isPrison(): bool
    {
        return $this->type === self::TYPE_PRISON;
    }

    public function clanBossDungeon(): BelongsTo
    {
        return $this->belongsTo(Dungeon::class, 'dungeon_id');
    }

    public function isReputationExchange(): bool
    {
        return $this->type === self::TYPE_REPUTATION_EXCHANGE;
    }

    public function isMageTower(): bool
    {
        return $this->type === self::TYPE_MAGE_TOWER;
    }

    public function isHolidayGiftPoint(): bool
    {
        return $this->type === self::TYPE_HOLIDAY_GIFTS;
    }

    /** Вход в данж (structures.dungeon_id) — открывает страницу данжа с кнопкой входа. */
    public function isDungeonEntrance(): bool
    {
        return $this->type === self::TYPE_DUNGEON_ENTRANCE && $this->dungeon_id !== null;
    }

    public function isMageTrainer(): bool
    {
        return $this->type === self::TYPE_MAGE_TRAINER;
    }
}
