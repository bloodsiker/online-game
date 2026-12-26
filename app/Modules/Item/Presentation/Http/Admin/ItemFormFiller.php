<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http\Admin;

use App\Modules\Item\Domain\Enums\InstantRewardType;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ShareItemInstantReward;
use App\Modules\Item\Infrastructure\Persistence\Models\ShareItemLockConfig;
use App\Modules\Item\Infrastructure\Persistence\Models\ShareItemLockpickConfig;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkillBook;
use App\Modules\Share\Domain\Enums\CombatPassiveType;
use App\Modules\Share\Domain\Enums\GatheringToolFamily;
use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Domain\Enums\ShareItemSlot;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Blacksmith\Domain\Enums\RuneRarity;
use App\Modules\Structure\Blacksmith\Domain\Enums\RuneTarget;
use App\Modules\Structure\Blacksmith\Domain\Enums\UpgradeScrollType;
use App\Modules\TreasureHunt\Application\Services\TreasureMapPublicationGuard;
use App\Services\Media\AdminImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Форма предмета в админке: проверка и перенос полей запроса в ShareItem,
 * плюс связанные настройки (замок сундука, отмычка, мгновенная награда, книга заклинания).
 */
class ItemFormFiller
{
    private readonly AdminImageStorage $imageStorage;

    private readonly TreasureMapPublicationGuard $publicationGuard;

    public function __construct(?AdminImageStorage $imageStorage = null, ?TreasureMapPublicationGuard $publicationGuard = null)
    {
        $this->imageStorage = $imageStorage ?? new AdminImageStorage;
        $this->publicationGuard = $publicationGuard ?? app(TreasureMapPublicationGuard::class);
    }

    /**
     * Заполняет и сохраняет предмет вместе со связанными настройками.
     *
     * @return ?string текст ошибки привязки книги к заклинанию, иначе null
     */
    public function save(ShareItem $item, Request $request): ?string
    {
        $this->fill($item, $request);
        $item->save();
        $this->syncLockConfig($item, $request);
        $this->syncLockpickConfig($item, $request);
        $this->syncInstantReward($item, $request);

        // Зовём всегда, а не только для BOOK: syncMagicSkillBook() сам снимает
        // привязку, если предмет книгой не является (см. IMPORTANT 10).
        return $this->syncMagicSkillBook($item, $request);
    }

    public function fill(ShareItem $item, Request $request): void
    {
        $request->validate([
            'type' => ['required', Rule::enum(ShareItemType::class)],
            'container_capacity' => ['exclude_unless:type,container', 'required', 'integer', 'between:1,100'],
            'container_allowed_types' => ['exclude_unless:type,container', 'required', 'array', 'min:1'],
            'container_allowed_types.*' => ['exclude_unless:type,container', 'distinct:strict', Rule::enum(ShareItemType::class)->only(array_filter(
                ShareItemType::cases(),
                static fn (ShareItemType $type): bool => $type->canBePacked(),
            ))],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'diamond_price' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'translations' => ['sometimes', 'array:uk'],
            'translations.uk' => ['sometimes', 'array:name,description'],
            'translations.uk.name' => ['nullable', 'string', 'max:255'],
            'translations.uk.description' => ['nullable', 'string'],
            'expire' => ['nullable', 'integer', 'min:1'],
            'max_drop_level_difference' => ['nullable', 'integer', 'between:0,255'],
            'gathering_time_seconds' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'gathering_respawn_seconds' => ['nullable', 'integer', 'min:1', 'max:604800'],
            'gathering_tool_family' => ['nullable', 'string', 'in:'.implode(',', array_column(GatheringToolFamily::cases(), 'value'))],
            'tool_family' => ['nullable', 'string', 'in:'.implode(',', array_column(GatheringToolFamily::cases(), 'value'))],
            'gathering_speed_bonus_percent' => ['nullable', 'integer', 'between:0,100'],
            'gathering_double_chance_percent' => ['nullable', 'integer', 'between:0,100'],
            'upgrade_to_share_item_id' => ['nullable', 'integer', 'exists:share_items,id'],
            'upgrade_gold_cost' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'lock_required_skill' => ['nullable', 'integer', 'between:0,300'],
            'lock_duration_seconds' => ['nullable', 'integer', 'between:2,3600'],
            'lockpicking_experience_reward' => ['nullable', 'integer', 'between:1,65535'],
            'minimum_success_chance_percent' => ['nullable', 'integer', 'between:0,95'],
            'trap_chance_penalty_percent' => ['nullable', 'integer', 'between:0,95'],
            'trap_effect_id' => ['nullable', 'integer', 'exists:effects,id'],
            'trap_effect_duration_seconds' => ['nullable', 'integer', 'between:1,86400'],
            'trap_damage_percent' => ['nullable', 'integer', 'between:0,100'],
            'lockpick_tier' => ['nullable', 'integer', 'between:1,6'],
            'lockpick_speed_bonus_percent' => ['nullable', 'integer', 'between:0,90'],
            'lockpick_failure_preserve_chance_percent' => ['nullable', 'integer', 'between:0,100'],
            'lockpick_trap_avoid_chance_percent' => ['nullable', 'integer', 'between:0,100'],
            'instant_reward_type' => ['nullable', 'prohibited_if:type,container', 'string', 'in:'.implode(',', array_column(InstantRewardType::cases(), 'value'))],
        ]);

        $type = ShareItemType::from($request->input('type'));
        if ($item->exists && $item->type !== $type
            && ($item->type === ShareItemType::CONTAINER || $type === ShareItemType::CONTAINER)
            && Item::without('itemInfo')->where('share_item_id', $item->id)->exists()) {
            throw ValidationException::withMessages(['type' => 'Тип контейнера можно менять до выдачи экземпляров предмета.']);
        }

        if ($type === ShareItemType::CONTAINER) {
            $item->container_capacity = $request->integer('container_capacity');
            $item->container_allowed_types = array_values($request->input('container_allowed_types'));
        } elseif ($item->type === ShareItemType::CONTAINER) {
            $item->container_capacity = null;
            $item->container_allowed_types = null;
        }

        $this->publicationGuard->assertCanActivate(
            item: $item, type: $type, active: (bool) $request->input('is_active', true),
        );

        $item->setTranslation('name', 'ru', $request->input('name'));
        $item->type = $type;
        $item->setTranslation('description', 'ru', $request->input('description') ?? '');
        foreach (['name', 'description'] as $field) {
            if ($request->has('translations.uk.'.$field)) {
                $value = $request->input('translations.uk.'.$field);
                if ($value === null || trim($value) === '') {
                    $item->forgetTranslation($field, 'uk');
                } else {
                    $item->setTranslation($field, 'uk', $value);
                }
            }
        }
        $image = $request->file('image');
        if ($image instanceof UploadedFile) {
            $oldImage = $item->getRawOriginal('image');
            $item->image = $this->storeItemImage($image);
            $this->imageStorage->deleteFromPublicDisk($oldImage);
        } elseif ($request->filled('image')) {
            $item->image = $request->input('image');
        } elseif ($request->boolean('delete_image')) {
            $this->imageStorage->deleteFromPublicDisk($item->getRawOriginal('image'));
            $item->image = null;
        }
        $transparentImage = $request->file('transparent_image');
        if ($transparentImage instanceof UploadedFile) {
            $oldTransparentImage = $item->getRawOriginal('transparent_image');
            $item->transparent_image = $this->storeItemImage($transparentImage);
            $this->imageStorage->deleteFromPublicDisk($oldTransparentImage);
        } elseif ($request->boolean('delete_transparent_image')) {
            $this->imageStorage->deleteFromPublicDisk($item->getRawOriginal('transparent_image'));
            $item->transparent_image = null;
        }
        $item->rarity = ItemRarity::from($request->input('rarity', ItemRarity::COMMON->value));
        $item->slot = $type === ShareItemType::TOOL
            ? ShareItemSlot::HAND
            : ($request->filled('slot') ? ShareItemSlot::from($request->input('slot')) : null);
        $item->price = (int) $request->input('price', 0);
        if ($request->has('diamond_price')) {
            $item->diamond_price = $request->input('diamond_price');
        }
        $item->upgrade_to_share_item_id = $request->filled('upgrade_to_share_item_id')
            ? (int) $request->input('upgrade_to_share_item_id')
            : null;
        if ($item->upgrade_to_share_item_id === $item->id) {
            $item->upgrade_to_share_item_id = null;
        }
        $item->upgrade_gold_cost = max(0, (int) $request->input('upgrade_gold_cost', 0));
        $item->break_crystal = (int) $request->input('break_crystal', 0);
        $item->count_use = (int) $request->input('count_use', 0);
        $item->max_drop_level_difference = $request->filled('max_drop_level_difference')
            ? (int) $request->input('max_drop_level_difference')
            : null;
        $item->expire = $request->filled('expire') ? (int) $request->input('expire') : null;
        $item->is_two_hand = (bool) $request->input('is_two_hand', false);
        $item->is_active = (bool) $request->input('is_active', true);
        $item->is_sell = (bool) $request->input('is_sell', true);
        $item->is_auction_sellable = (bool) $request->input('is_auction_sellable', false);
        $item->is_give = (bool) $request->input('is_give', true);
        $item->is_clan_warehouse_allowed = (bool) $request->input('is_clan_warehouse_allowed', true);
        $item->is_warehouse_allowed = (bool) $request->input('is_warehouse_allowed', true);
        $item->is_droppable = (bool) $request->input('is_droppable', true);
        $item->is_stackable = $type->isEquipment() || in_array($type, [ShareItemType::CHEST, ShareItemType::HOLIDAY_GIFT], true)
            ? false
            : (bool) $request->input('is_stackable', false);
        $item->is_weight = (bool) $request->input('is_weight', true);
        $item->is_slot_usable = (bool) $request->input('is_slot_usable', false);
        if ($type === ShareItemType::HOLIDAY_GIFT) {
            $item->is_sell = false;
            $item->is_auction_sellable = false;
            $item->is_give = false;
            $item->is_clan_warehouse_allowed = false;
            $item->is_warehouse_allowed = false;
            $item->is_slot_usable = false;
        }
        $item->is_use = $type !== ShareItemType::HOLIDAY_GIFT && (bool) $request->input('is_use', false);
        if ($request->filled('instant_reward_type')) {
            // Мгновенная награда существует только как шаблон для добычи.
            $item->is_sell = false;
            $item->is_auction_sellable = false;
            $item->is_give = false;
            $item->is_clan_warehouse_allowed = false;
            $item->is_warehouse_allowed = false;
            $item->is_droppable = false;
            $item->is_stackable = false;
            $item->is_slot_usable = false;
            $item->is_use = false;
            $item->is_weight = false;
        }
        $item->skill_id = $request->filled('skill_id') ? (int) $request->input('skill_id') : null;
        $item->skill_lvl = $request->filled('skill_lvl') ? (int) $request->input('skill_lvl') : null;
        $item->skill_exp = $request->filled('skill_exp') ? (int) $request->input('skill_exp') : null;
        $item->gathering_time_seconds = $type->isGatheringResource() && $request->filled('gathering_time_seconds')
            ? (int) $request->input('gathering_time_seconds')
            : null;
        $item->gathering_respawn_seconds = $type->isGatheringResource() && $request->filled('gathering_respawn_seconds')
            ? (int) $request->input('gathering_respawn_seconds')
            : null;
        $item->gathering_tool_family = $type->isGatheringResource() && $request->filled('gathering_tool_family')
            ? $request->input('gathering_tool_family')
            : null;
        $item->tool_family = $type === ShareItemType::TOOL && $request->filled('tool_family')
            ? $request->input('tool_family')
            : null;
        $item->gathering_speed_bonus_percent = $type === ShareItemType::TOOL
            ? min(100, max(0, (int) $request->input('gathering_speed_bonus_percent', 0)))
            : 0;
        $item->gathering_double_chance_percent = $type === ShareItemType::TOOL
            ? min(100, max(0, (int) $request->input('gathering_double_chance_percent', 0)))
            : 0;

        // Свиток заточки
        $item->upgrade_scroll_type = $request->filled('upgrade_scroll_type')
            ? UpgradeScrollType::from($request->input('upgrade_scroll_type'))
            : null;

        // Камень
        if ($type === ShareItemType::GEM) {
            $raw = $request->input('gem_stats_json', '[]');
            $item->gem_stats = json_decode($raw, true) ?: [];
        }

        // Руна
        if ($type === ShareItemType::RUNE) {
            $raw = $request->input('rune_rarity');
            $item->rune_rarity = $raw ? RuneRarity::from($raw) : null;
            $pool = $request->input('rune_stat_pool', []);
            $item->rune_stat_pool = count($pool) > 0 ? $pool : null;
            $item->rune_target = RuneTarget::tryFrom((string) $request->input('rune_target')) ?? RuneTarget::EQUIPMENT;
        }

        // Встроенная пассивка (оружие/щит)
        if (in_array($type, [ShareItemType::WEAPON, ShareItemType::SHIELD], true)) {
            $raw = $request->input('innate_passive_type');
            $item->innate_passive_type = $raw ? CombatPassiveType::from($raw) : null;
            $item->innate_passive_value = $item->innate_passive_type !== null && $request->filled('innate_passive_value')
                ? (int) $request->input('innate_passive_value')
                : null;
        } else {
            $item->innate_passive_type = null;
            $item->innate_passive_value = null;
        }
    }

    public function syncLockConfig(ShareItem $item, Request $request): void
    {
        if ($item->type !== ShareItemType::CHEST) {
            $item->lockConfig()->delete();

            return;
        }

        ShareItemLockConfig::query()->updateOrCreate(
            ['share_item_id' => $item->id],
            [
                'lock_required_skill' => (int) $request->input('lock_required_skill', 0),
                'lock_duration_seconds' => (int) $request->input('lock_duration_seconds', 12),
                'experience_reward' => $request->filled('lockpicking_experience_reward')
                    ? (int) $request->input('lockpicking_experience_reward')
                    : null,
                'minimum_success_chance_percent' => (int) $request->input('minimum_success_chance_percent', 5),
                'trap_chance_penalty_percent' => (int) $request->input('trap_chance_penalty_percent', 0),
                'trap_effect_id' => $request->filled('trap_effect_id') ? $request->integer('trap_effect_id') : null,
                'trap_effect_duration_seconds' => (int) $request->input('trap_effect_duration_seconds', 60),
                'trap_damage_percent' => (int) $request->input('trap_damage_percent', 0),
            ],
        );
    }

    public function syncInstantReward(ShareItem $item, Request $request): void
    {
        if (! $request->filled('instant_reward_type')) {
            $item->instantReward()->delete();

            return;
        }

        ShareItemInstantReward::query()->updateOrCreate(
            ['share_item_id' => $item->id],
            ['reward_type' => InstantRewardType::from($request->string('instant_reward_type')->toString())],
        );
    }

    public function syncLockpickConfig(ShareItem $item, Request $request): void
    {
        if ($item->type !== ShareItemType::LOCKPICK) {
            $item->lockpickConfig()->delete();

            return;
        }

        ShareItemLockpickConfig::query()->updateOrCreate(
            ['share_item_id' => $item->id],
            [
                'tier' => (int) $request->input('lockpick_tier', 1),
                'speed_bonus_percent' => (int) $request->input('lockpick_speed_bonus_percent', 0),
                'failure_preserve_chance_percent' => (int) $request->input('lockpick_failure_preserve_chance_percent', 0),
                'trap_avoid_chance_percent' => (int) $request->input('lockpick_trap_avoid_chance_percent', 0),
            ],
        );
    }

    /** Возвращает текст ошибки, если заклинание уже привязано к другой книге, иначе null. */
    public function syncMagicSkillBook(ShareItem $item, Request $request): ?string
    {
        // Предмет не книга (в том числе — перестал ей быть после смены типа):
        // привязку надо снять. Иначе осиротевшая строка magic_skill_books
        // держит заклинание «занятым» (unique magic_skill_id не даёт привязать
        // его к настоящей книге), а LearnMagicSkillFromBook продолжает учить
        // заклинанию с предмета, который книгой уже не является.
        if ($item->type !== ShareItemType::BOOK) {
            MagicSkillBook::where('share_item_id', $item->id)->delete();

            return null;
        }

        $magicSkillId = $request->filled('magic_skill_id') ? (int) $request->input('magic_skill_id') : null;

        if ($magicSkillId === null) {
            MagicSkillBook::where('share_item_id', $item->id)->delete();

            return null;
        }

        $alreadyLinkedToAnotherBook = MagicSkillBook::where('magic_skill_id', $magicSkillId)
            ->where('share_item_id', '!=', $item->id)
            ->exists();

        if ($alreadyLinkedToAnotherBook) {
            return 'Это заклинание уже привязано к другой книге.';
        }

        MagicSkillBook::updateOrCreate(
            ['share_item_id' => $item->id],
            ['magic_skill_id' => $magicSkillId],
        );

        return null;
    }

    private function storeItemImage(UploadedFile $file): string
    {
        return $this->imageStorage->storeOnPublicDisk($file, 'items');
    }
}
