<?php

declare(strict_types=1);

namespace App\Modules\User\Domain\Settings;

final class GameSettingsDefinition
{
    /** Only implemented settings belong here. Add each new key with its type, default and validation. */
    private const DEFINITIONS = [
        'character_tutorial_pending' => ['default' => false, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'language' => ['default' => 'ru', 'type' => 'language', 'rules' => ['sometimes', 'required', 'string', 'in:ru,uk']],
        'chat_time_mode' => ['default' => 'server', 'type' => 'chat_time_mode', 'rules' => ['sometimes', 'required', 'string', 'in:server,local']],
        'chat_timezone' => ['default' => 'Europe/Kyiv', 'type' => 'timezone', 'rules' => ['sometimes', 'required', 'string', 'max:64']],
        'show_map' => ['default' => true, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'map_side' => ['default' => 'right', 'type' => 'map_side', 'rules' => ['sometimes', 'required', 'string', 'in:left,right']],
        'show_hotbar' => ['default' => true, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'show_item_tooltips' => ['default' => true, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        // «Догоняющее действие»: нажатие перехода во время кулдауна откладывается и выполняется, когда кулдаун закончится.
        'catch_up_actions' => ['default' => false, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'weather_effects' => ['default' => true, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'battle_monster_images' => ['default' => true, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'low_health_warning' => ['default' => true, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'auto_loot_enabled' => ['default' => true, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        // После отправки приватного сообщения в поле ввода остаётся prv[NAME] для продолжения переписки.
        'chat_keep_private_recipient' => ['default' => true, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'chat_sound_enabled' => ['default' => false, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'volume' => ['default' => 50, 'type' => 'int', 'rules' => ['sometimes', 'required', 'integer', 'between:0,100']],
        'sound_mention' => ['default' => 0, 'type' => 'int', 'rules' => ['sometimes', 'required', 'integer', 'between:0,6']],
        'sound_private' => ['default' => 0, 'type' => 'int', 'rules' => ['sometimes', 'required', 'integer', 'between:0,6']],
        'sound_clan' => ['default' => 0, 'type' => 'int', 'rules' => ['sometimes', 'required', 'integer', 'between:0,6']],
        'sound_trade' => ['default' => 0, 'type' => 'int', 'rules' => ['sometimes', 'required', 'integer', 'between:0,6']],
        'mute_open_chat' => ['default' => false, 'type' => 'bool', 'rules' => ['sometimes', 'required', 'boolean']],
        'sound_battle' => ['default' => 0, 'type' => 'int', 'rules' => ['sometimes', 'required', 'integer', 'between:0,6']],
        'sound_dungeon' => ['default' => 0, 'type' => 'int', 'rules' => ['sometimes', 'required', 'integer', 'between:0,6']],
        'sound_mail' => ['default' => 0, 'type' => 'int', 'rules' => ['sometimes', 'required', 'integer', 'between:0,6']],
        'sound_gathering' => ['default' => 0, 'type' => 'int', 'rules' => ['sometimes', 'required', 'integer', 'between:0,6']],
        // Горячие клавиши: действие => KeyboardEvent.code (см. HotkeyActions).
        'hotkeys' => ['default' => [], 'type' => 'hotkeys', 'rules' => ['sometimes', 'array'], 'item_rules' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{1,20}$/']],
        // Клавиши заклинаний: id заклинания => KeyboardEvent.code.
        'magic_hotkeys' => ['default' => [], 'type' => 'magic_hotkeys', 'rules' => ['sometimes', 'array', 'max:200'], 'item_rules' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{1,20}$/']],
        // Карты (maps.id), на которых не показываются другие игроки и их перемещение. 0 — пустое значение формы.
        'hidden_players_maps' => ['default' => [], 'type' => 'id_list', 'rules' => ['sometimes', 'array', 'max:200'], 'item_rules' => ['integer', 'min:0']],
    ];

    public static function defaults(): array
    {
        $defaults = array_map(fn (array $definition): mixed => $definition['default'], self::DEFINITIONS);
        $defaults['hotkeys'] = HotkeyActions::defaults();

        return $defaults;
    }

    public static function rules(): array
    {
        $rules = [];
        foreach (self::DEFINITIONS as $key => $definition) {
            $rules[$key] = $definition['rules'];
            if ($definition['type'] === 'timezone') {
                $rules[$key][] = static function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! self::isValidTimezone($value)) {
                        $fail(__('ui.chat_timezone_invalid'));
                    }
                };
            }
            if (isset($definition['item_rules'])) {
                $rules[$key.'.*'] = $definition['item_rules'];
            }
        }

        return $rules;
    }

    public static function normalize(array $values): array
    {
        $result = [];
        foreach (self::DEFINITIONS as $key => $definition) {
            if (array_key_exists($key, $values)) {
                $result[$key] = match ($definition['type']) {
                    'bool' => (bool) $values[$key],
                    'int' => self::normalizeInteger(key: $key, value: $values[$key]),
                    'language' => in_array($values[$key], ['ru', 'uk'], true) ? $values[$key] : 'ru',
                    'chat_time_mode' => in_array($values[$key], ['server', 'local'], true) ? $values[$key] : 'server',
                    'timezone' => self::normalizeTimezone($values[$key]),
                    'map_side' => in_array($values[$key], ['left', 'right'], true) ? $values[$key] : 'right',
                    'id_list' => self::normalizeIds(value: $values[$key]),
                    'hotkeys' => HotkeyActions::normalize($values[$key]),
                    'magic_hotkeys' => HotkeyActions::normalizeMagic($values[$key]),
                };
            }
        }

        return $result;
    }

    /** @return list<int> уникальные положительные id по возрастанию */
    private static function normalizeIds(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }
        $ids = array_values(array_unique(array_filter(
            array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $value),
            fn (int $id): bool => $id > 0,
        )));
        sort($ids);

        return $ids;
    }

    private static function normalizeInteger(string $key, mixed $value): int
    {
        // Preserve the sounds previously enabled by checkboxes in stored JSON settings.
        $legacyEventSounds = ['sound_battle' => 1, 'sound_dungeon' => 2, 'sound_mail' => 3, 'sound_gathering' => 4];
        if (is_bool($value) && isset($legacyEventSounds[$key])) {
            return $value ? $legacyEventSounds[$key] : 0;
        }

        return (int) $value;
    }

    private static function normalizeTimezone(mixed $value): string
    {
        if (self::isFixedOffset($value)) {
            return $value;
        }

        static $identifiers = null;
        $identifiers ??= array_fill_keys(\DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true);

        return is_string($value) && isset($identifiers[$value]) ? $value : 'Europe/Kyiv';
    }

    private static function isValidTimezone(mixed $value): bool
    {
        if (self::isFixedOffset($value)) {
            return true;
        }

        static $identifiers = null;
        $identifiers ??= array_fill_keys(\DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true);

        return is_string($value) && isset($identifiers[$value]);
    }

    private static function isFixedOffset(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/^([+-])(\d{2}):(\d{2})$/', $value, $matches) !== 1) {
            return false;
        }

        $hours = (int) $matches[2];
        $minutes = (int) $matches[3];
        if ($minutes > 59 || $minutes % 15 !== 0) {
            return false;
        }

        return $matches[1] === '-'
            ? $hours < 12 || ($hours === 12 && $minutes === 0)
            : $hours < 14 || ($hours === 14 && $minutes === 0);
    }
}
