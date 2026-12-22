<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemTooltip;

use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Share\Domain\Enums\ItemEffectType;
use App\Modules\Share\Domain\Enums\ItemEffectValueType;
use App\Modules\Share\Domain\Enums\ShareItemSlot;
use App\Modules\Share\Domain\Enums\ShareItemStatType;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Blacksmith\Domain\Services\ArtifactUpgradeRules;
use App\Modules\Structure\Blacksmith\Domain\Services\ElementInfusionRules;

/**
 * Строит массив строк характеристик для тултипа предмета.
 * Каждая строка: ['title' => '...', 'value' => '...']
 */
final class ItemTooltipStatsBuilder
{
    /** @return array<int, array{title: string, value: string}> */
    public static function buildForTooltip(ShareItem $item, int $upgradeLvl = 0): array
    {
        $stats = array_values(array_filter(
            self::build($item, $upgradeLvl),
            static fn (array $stat): bool => $stat['title'] !== ItemEffectType::RESTORE_LOST_EXP->label(),
        ));

        if ($item->useLimit !== null) {
            $stats[] = [
                'title' => __('Ограничение использования'),
                'value' => sprintf(
                    '%d %s за %s',
                    $item->useLimit->max_uses,
                    self::usesWord($item->useLimit->max_uses),
                    self::formatDuration($item->useLimit->period_seconds),
                ),
            ];
        }

        if ($item->effect_group !== null) {
            $stats[] = [
                'title' => __('Группа эффектов'),
                'value' => sprintf('<span style="color:%s">%s</span>', $item->effect_group->color(), e($item->effect_group->label())),
            ];
        }

        array_push($stats, ...self::buildStoneElement($item));

        if ($item->type === ShareItemType::LOCKPICK && $item->lockpickConfig !== null) {
            $config = $item->lockpickConfig;
            $requiredSkill = $config->tier === 1 ? 1 : ($config->tier - 1) * 50;
            array_push($stats,
                ['title' => __('Тир отмычки'), 'value' => (string) $config->tier],
                ['title' => __('Требуется Взломщик'), 'value' => (string) $requiredSkill],
                ['title' => __('Ускорение взлома'), 'value' => '+'.$config->speed_bonus_percent.'%'],
                ['title' => __('Сохранение при неудаче'), 'value' => $config->failure_preserve_chance_percent.'%'],
                ['title' => __('Обход ловушки'), 'value' => $config->trap_avoid_chance_percent.'%'],
            );
        }

        return $stats;
    }

    private static function formatDuration(int $seconds): string
    {
        return match (true) {
            $seconds % 86400 === 0 => self::formatAmount((int) ($seconds / 86400), __('день'), __('дня'), __('дней')),
            $seconds % 3600 === 0 => self::formatAmount((int) ($seconds / 3600), __('час'), __('часа'), __('часов')),
            $seconds % 60 === 0 => self::formatAmount((int) ($seconds / 60), __('минуту'), __('минуты'), __('минут')),
            default => self::formatAmount($seconds, __('секунду'), __('секунды'), __('секунд')),
        };
    }

    private static function formatAmount(int $value, string $one, string $few, string $many): string
    {
        $mod100 = $value % 100;
        $mod10 = $value % 10;
        $word = $mod100 >= 11 && $mod100 <= 14
            ? $many
            : match ($mod10) {
                1 => $one,
                2, 3, 4 => $few,
                default => $many,
            };

        return $value.' '.$word;
    }

    private static function usesWord(int $count): string
    {
        $mod100 = $count % 100;
        $mod10 = $count % 10;

        if ($mod100 >= 11 && $mod100 <= 14) {
            return __('раз');
        }

        return match ($mod10) {
            1 => __('раз'),
            2, 3, 4 => __('раза'),
            default => __('раз'),
        };
    }

    /**
     * Содержимое конкретного колчана: тип стрел и заполненность.
     *
     * @return list<array{title: string, value: string}>
     */
    public static function buildQuiverContents(Item $item): array
    {
        if ($item->itemInfo->type !== ShareItemType::QUIVER) {
            return [];
        }

        $capacity = (int) ($item->itemInfo->quiver_capacity ?? 0);
        $arrow = $item->quiver_arrow_count > 0 ? $item->quiverArrow : null;

        return [[
            'title' => __('В колчане'),
            'value' => $arrow !== null
                ? sprintf('%s — %d/%d', $arrow->name, $item->quiver_arrow_count, $capacity)
                : sprintf(__('пусто (0/%d)'), $capacity),
        ]];
    }

    /** @return list<array{title: string, value: string}> */
    public static function buildSpecialInfo(ShareItem $item): array
    {
        $spell = BookSpellInfo::skillFor($item);
        if ($spell !== null) {
            return [
                // top: в тултипе эти строки идут выше блока «Требования» (item_tooltip.js).
                ['title' => BookSpellInfo::kindLabel($spell), 'value' => (string) $spell->name, 'top' => true],
                ['title' => __('Изучить'), 'value' => __('Наставник магии'), 'top' => true],
            ];
        }

        if ($item->type === ShareItemType::TREASURE_MAP) {
            $item->loadMissing('treasureMapConfig');
            $config = $item->treasureMapConfig;
            if ($config) {
                return [
                    ['title' => __('treasure.required_points'), 'value' => (string) $config->required_reputation],
                ];
            }
        }

        if ($item->type === ShareItemType::CONTAINER) {
            $types = collect($item->container_allowed_types)
                ->map(fn (string $type) => ShareItemType::tryFrom($type)?->label())->filter()->implode(', ');

            return [
                ['title' => __('item-container.slots'), 'value' => (string) $item->container_capacity],
                ['title' => __('item-container.storage_types'), 'value' => $types],
            ];
        }

        return $item->effects
            ->filter(static fn ($effect): bool => $effect->effect_type === ItemEffectType::RESTORE_LOST_EXP)
            ->map(static fn ($effect): array => [
                'title' => $effect->effect_type->label(),
                'value' => $effect->value_type === ItemEffectValueType::PERCENT
                    ? $effect->value.'%'
                    : (string) $effect->value,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{title: string, value: string}>
     */
    public static function build(ShareItem $item, int $upgradeLvl = 0): array
    {
        $stats = [];

        // Слот экипировки
        if ($item->slot !== null) {
            $stats[] = ['title' => __('Слот'), 'value' => $item->slot->label()];
        }

        // Двуручное оружие
        if ($item->is_two_hand) {
            $stats[] = ['title' => __('Тип'), 'value' => __('Двуручное')];
        }

        if ($item->type === ShareItemType::QUIVER && $item->quiver_capacity !== null) {
            $stats[] = ['title' => __('Вместимость'), 'value' => sprintf(__('%d стрел'), $item->quiver_capacity)];
        }

        // Бонус заточки: +5% за уровень, так же как считает PlayerStatService::fromEquipment()
        // Оружие усиливает свой урон, броня — свою броню, артефакт — все собственные статы.
        $upgradeMultiplier = 1 + ($upgradeLvl * 5 / 100);
        $isWeaponSlot = $item->slot === ShareItemSlot::HAND;
        $isArmorSlot = $item->slot !== null && in_array($item->slot, ShareItemSlot::armorSlots(), true);

        // Пассивные статы из share_item_stats
        // attack_min и attack_max объединяем в одну строку "X – Y"
        $attackMin = null;
        $attackMax = null;

        foreach ($item->stats as $stat) {
            $artifactValue = (float) $stat->value;
            if ($item->type === ShareItemType::ARTIFACT) {
                $artifactValue += ArtifactUpgradeRules::bonus($artifactValue, $upgradeLvl);
            }
            if ($stat->stat_type === ShareItemStatType::ATTACK_MIN) {
                $attackMin = $artifactValue;

                continue;
            }
            if ($stat->stat_type === ShareItemStatType::ATTACK_MAX) {
                $attackMax = $artifactValue;

                continue;
            }

            $value = $item->type === ShareItemType::ARTIFACT ? round($artifactValue, 4) : $stat->value;
            if ($item->type !== ShareItemType::ARTIFACT && $upgradeLvl > 0 && $isArmorSlot && $stat->stat_type === ShareItemStatType::ARMOR && ! $stat->isPercent()) {
                $value = floor($value * $upgradeMultiplier);
            }

            // Нулевая характеристика игроку ничего не даёт — не показываем строку.
            if ((float) $value === 0.0) {
                continue;
            }

            $valueStr = $stat->isPercent() ? $value.'%' : (string) $value;
            $stats[] = ['title' => $stat->stat_type->label(), 'value' => '+'.$valueStr];
        }

        if ($upgradeLvl > 0 && $isWeaponSlot && $item->type !== ShareItemType::ARTIFACT) {
            $attackMin = $attackMin !== null ? floor($attackMin * $upgradeMultiplier) : null;
            $attackMax = $attackMax !== null ? floor($attackMax * $upgradeMultiplier) : null;
        }

        // Нулевой диапазон атаки (0 .. 0) не несёт информации — пропускаем строку.
        if (((float) ($attackMin ?? 0)) !== 0.0 || ((float) ($attackMax ?? 0)) !== 0.0) {
            $stats[] = [
                'title' => __('Атака'),
                'value' => '+'.($attackMin ?? 0).' .. +'.($attackMax ?? 0),
            ];
        }

        // Активные эффекты из share_item_effects (зелья, баффы)
        foreach ($item->effects as $effect) {
            // Противоядие: снятие дебаффа + иммунитет + лечение показываем отдельными строками,
            // даже при нулевом лечении (сам факт снятия — главное свойство предмета).
            if ($effect->effect_type->curedEffectType() !== null) {
                $stats[] = ['title' => $effect->effect_type->label(), 'value' => '✓'];
                if ((int) $effect->duration_seconds > 0) {
                    $stats[] = ['title' => __('Иммунитет'), 'value' => $effect->duration_seconds.' сек.'];
                }
                if ((float) $effect->value > 0) {
                    $stats[] = ['title' => ItemEffectType::HEAL_HP->label(), 'value' => '+'.$effect->value.'%'];
                }

                continue;
            }

            // Механизм: какой предмет и сколько даёт за использование.
            if ($effect->effect_type === ItemEffectType::PRODUCE_ITEM) {
                $stats[] = ['title' => $effect->effect_type->label(), 'value' => $effect->targetItem?->name.' × '.(int) $effect->value];

                continue;
            }

            // Телепорт: куда переносит.
            if ($effect->effect_type === ItemEffectType::TELEPORT_LOCATION) {
                $locationName = Location::query()->whereKey((int) $effect->value)->first()?->name;
                $stats[] = ['title' => $effect->effect_type->label(), 'value' => (string) ($locationName ?? '—')];

                continue;
            }

            // Eternum: сколько очков какой репутации даёт 1 шт.
            if ($effect->effect_type === ItemEffectType::GRANT_REPUTATION) {
                $stats[] = ['title' => __('Репутация «:name»', ['name' => (string) $effect->reputation?->name]), 'value' => '+'.(int) $effect->value.' '.__('за 1 шт.')];

                continue;
            }

            // «Сфера премиума»: уровень и срок.
            if ($effect->effect_type === ItemEffectType::GRANT_PREMIUM) {
                $stats[] = [
                    'title' => __('Премиум'),
                    'value' => __(':level уровня на :time', ['level' => (int) $effect->value, 'time' => format_game_duration((int) $effect->duration_seconds)]),
                ];

                continue;
            }

            // «Свиток расширения хранилища»: сколько ячеек добавляет.
            if ($effect->effect_type === ItemEffectType::EXPAND_WAREHOUSE) {
                $stats[] = ['title' => __('Личное хранилище'), 'value' => '+'.(int) $effect->value.' '.__('ячеек')];

                continue;
            }

            // Нулевое значение эффекта — либо ничего не даёт, либо техническая
            // заглушка (сумма считается динамически в самой стратегии эффекта,
            // см. RestoreLostExpStrategy/RespecStatsStrategy) — строку не показываем.
            if ((float) $effect->value === 0.0) {
                continue;
            }

            $valueStr = $effect->value_type === ItemEffectValueType::PERCENT
                ? $effect->value.'%'
                : (string) $effect->value;

            if ($effect->duration_seconds) {
                $valueStr .= ' ('.$effect->duration_seconds.' сек.)';
            }

            $stats[] = ['title' => $effect->effect_type->label(), 'value' => '+'.$valueStr];
        }

        return $stats;
    }

    /**
     * @return array<int, array{title: string, value: string}>
     */
    public static function buildRequirements(ShareItem $item): array
    {
        $reqs = [];

        foreach ($item->requirements as $req) {
            $reqs[] = [
                'title' => $req->label(),
                'type' => $req->type->value,
                'stat_key' => $req->stat_key,
                'skill_id' => $req->skill_id,
                'min_value' => $req->min_value,
            ];
        }

        // Гримуар: требования для изучения заклинания (item_tooltip.js сам красит их по статам игрока).
        $spell = BookSpellInfo::skillFor($item);
        if ($spell !== null) {
            foreach (BookSpellInfo::requirements($spell) as $req) {
                $reqs[] = [
                    'title' => $req->label(),
                    'type' => $req->type->value,
                    'stat_key' => $req->stat_key,
                    'skill_id' => $req->skill_id,
                    'min_value' => $req->min_value,
                ];
            }
        }

        return $reqs;
    }

    /**
     * Пустые сокеты и установленные камни (item_gems). Каждый камень — заголовочная
     * строка (header) с его именем (ссылка на карточку камня в справочнике),
     * дальше каждая характеристика отдельной строкой (не одной строкой через запятую).
     * Цвет строк — цвет редкости самого камня (ItemRarity::color()), а не
     * фиксированный цвет секции.
     *
     * @return array<int, array{title: string, value: string, header?: bool, url?: string, color: string}>
     */
    /**
     * Строка камня стихии: «Стихия: +5 Огонь». Пусто для остальных предметов.
     *
     * @return array<int, array{title: string, value: string}>
     */
    public static function buildStoneElement(ShareItem $item): array
    {
        if ($item->type !== ShareItemType::ELEMENT_STONE || $item->element === null) {
            return [];
        }

        return [[
            'title' => __('Стихия'),
            'value' => sprintf('<span style="color:%s">+%d %s</span>', $item->element->color(), ElementInfusionRules::STEP, e($item->element->label())),
        ]];
    }

    /**
     * Стихия экземпляра: у оружия — атакующая стихия, у частей доспеха и щита — сопротивления. Пусто, если стихии нет.
     *
     * @return array<int, array{title: string, value: string}>
     */
    public static function buildElements(Item $item): array
    {
        $cap = ElementInfusionRules::capFor($item->itemInfo->type);
        if ($cap === 0) {
            return [];
        }

        if ($item->itemInfo->type === ShareItemType::WEAPON) {
            return $item->element === null || (int) $item->element_value <= 0 ? [] : [[
                'title' => __('Стихия атаки'),
                'value' => sprintf('<span style="color:%s">%s %d</span> / %d', $item->element->color(), e($item->element->label()), (int) $item->element_value, $cap),
            ]];
        }

        return $item->elementResists->where('value', '>', 0)->sortByDesc('value')->map(static fn ($resist): array => [
            'title' => __('Защита от стихии'),
            'value' => sprintf('<span style="color:%s">%s %d</span>', $resist->element->color(), e($resist->element->label()), (int) $resist->value),
        ])->values()->all();
    }

    public static function buildGems(Item $item): array
    {
        $rows = [];
        $emptySockets = (int) $item->socket_count - $item->gems->count();

        if ($emptySockets > 0) {
            $rows[] = ['title' => __('Пустые сокеты'), 'value' => (string) $emptySockets, 'color' => '#3300ff'];
        }

        foreach ($item->gems as $gem) {
            $color = $gem->gemInfo->rarity->color();
            $rows[] = [
                'title' => $gem->gemInfo->name,
                'value' => '',
                'header' => true,
                'url' => route('items.info.share', ['id' => $gem->gemInfo->id]),
                'color' => $color,
            ];
            array_push($rows, ...self::formatStatEntries($gem->gemInfo->gem_stats ?? [], $color));
        }

        return $rows;
    }

    /** @return list<array{color: string}> */
    public static function buildSocketIndicators(Item $item): array
    {
        $indicators = [];
        foreach ($item->gems as $gem) {
            if ($gem->gemInfo !== null && $gem->socket_index < $item->socket_count) {
                $indicators[] = ['color' => $gem->gemInfo->rarity?->color() ?? '#666666'];
            }
        }

        return $indicators;
    }

    /** @return list<array{color: string}> */
    public static function buildRuneIndicators(Item $item): array
    {
        $indicators = [];
        foreach ($item->runes as $rune) {
            if ($rune->runeInfo !== null) {
                $indicators[] = ['color' => $rune->runeInfo->rarity?->color() ?? '#666666'];
            }
        }

        return $indicators;
    }

    /**
     * Вплавленные в слоты руны (item_runes) — прокрученные статы и пассивка,
     * тем же построчным форматом и цветом редкости, что и камни.
     *
     * @return array<int, array{title: string, value: string, header?: bool, url?: string, color: string}>
     */
    public static function buildRunes(Item $item): array
    {
        $rows = [];

        foreach ($item->runes as $rune) {
            $color = $rune->runeInfo->rarity->color();
            $rows[] = [
                'title' => $rune->runeInfo->name,
                'value' => '',
                'header' => true,
                'url' => route('items.info.share', ['id' => $rune->runeInfo->id]),
                'color' => $color,
            ];
            array_push($rows, ...self::formatStatEntries($rune->stats ?? [], $color));

            if ($rune->passive_skill) {
                $rows[] = ['title' => __('Пассивка'), 'value' => $rune->passive_skill['description'], 'color' => $color];
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $entries
     * @return array<int, array{title: string, value: string, color: string}>
     */
    private static function formatStatEntries(array $entries, string $color): array
    {
        $rows = [];

        foreach ($entries as $entry) {
            $key = $entry['type'] ?? $entry['stat'] ?? null;

            if (! $key) {
                continue;
            }

            // Нулевая характеристика игроку ничего не даёт — не показываем строку.
            if ((float) ($entry['value'] ?? 0) === 0.0) {
                continue;
            }

            $valueStr = ($entry['is_percent'] ?? false) ? ($entry['value'] ?? 0).'%' : (string) ($entry['value'] ?? 0);
            $rows[] = ['title' => self::statLabel($key), 'value' => '+'.$valueStr, 'color' => $color];
        }

        return $rows;
    }

    private static function statLabel(string $key): string
    {
        return ShareItemStatType::tryFrom($key)?->label() ?? match ($key) {
            'attack' => __('Атака'),
            'strength' => __('Сила'),
            'mp_max' => __('Уровень маны'),
            default => ucfirst($key),
        };
    }
}
