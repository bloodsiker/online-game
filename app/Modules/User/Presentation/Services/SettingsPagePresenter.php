<?php

declare(strict_types=1);

namespace App\Modules\User\Presentation\Services;

use App\Modules\User\Application\Services\ProfileMarkupRenderer;
use App\Modules\User\Domain\Settings\HotkeyActions;
use App\Modules\User\Infrastructure\Persistence\Models\UserProfile;

final class SettingsPagePresenter
{
    public function game(array $data): array
    {
        $settings = $data['gameSettings'];
        $hotkeys = HotkeyActions::normalize($settings['hotkeys'] ?? []);
        $magicHotkeys = HotkeyActions::normalizeMagic($settings['magic_hotkeys'] ?? []);
        $settings['hotkeys'] = $hotkeys;
        $settings['magic_hotkeys'] = $magicHotkeys;

        $hotkeyRows = [];
        foreach (HotkeyActions::defaults() as $action => $default) {
            $hotkeyRows[] = [
                'action' => $action,
                'label' => $this->hotkeyLabel($action),
                'value' => $hotkeys[$action],
                'default' => $default,
            ];
        }

        $magicRows = [];
        foreach ($data['magicSkills'] ?? [] as $skill) {
            $id = (int) $skill['id'];
            $magicRows[] = [
                'id' => $id,
                'label' => (string) $skill['name'],
                'value' => $magicHotkeys[$id] ?? '',
            ];
        }

        $soundOptions = [['value' => 0, 'label' => __('ui.no_sound')]];
        for ($sound = 1; $sound <= 6; $sound++) {
            $soundOptions[] = ['value' => $sound, 'label' => __('ui.notification', ['number' => $sound])];
        }

        $visibilityMaps = [];
        foreach ($data['visibilityMaps'] ?? [] as $mapId => $mapName) {
            $visibilityMaps[] = ['id' => (int) $mapId, 'name' => (string) $mapName];
        }

        $telegramAccount = $data['telegramAccount'] ?? null;
        $telegramLink = session('telegram_link');
        $linkTtl = (int) config('telegram.link_ttl_minutes');

        $page = $this->base('game', __('ui.game_settings'));
        $page['game'] = [
            'settings' => $settings,
            'autoLootAvailable' => (bool) ($data['autoLootAvailable'] ?? false),
            'visibilityMaps' => $visibilityMaps,
            'hotkeys' => $hotkeyRows,
            'magicHotkeys' => $magicRows,
            'forbiddenKeys' => HotkeyActions::forbidden(),
            'soundOptions' => $soundOptions,
            'soundBase' => asset('audio/notifications').'/',
            'languages' => [
                ['value' => 'ru', 'label' => 'Русский'],
                ['value' => 'uk', 'label' => 'Українська'],
            ],
            'telegram' => [
                'linked' => $telegramAccount !== null,
                'username' => $telegramAccount?->username,
                'telegramUserId' => $telegramAccount?->telegramUserId,
                'available' => (bool) ($data['telegramAvailable'] ?? false),
                'link' => is_string($telegramLink) && $telegramLink !== '' ? $telegramLink : null,
                'ttlMinutes' => $linkTtl,
                'instructions' => __('telegram.link_instructions', ['minutes' => $linkTtl]),
            ],
        ];

        return $page;
    }

    public function profile(?UserProfile $profile): array
    {
        $page = $this->base('profile', __('ui.profile'));
        $page['profile'] = [
            'real_name' => $profile?->real_name,
            'residence' => $profile?->residence,
            'motto' => $profile?->motto,
            'about' => $profile?->about,
            'notes' => $profile?->notes,
            'markup' => [
                'previewUrl' => route('settings.profile.preview'),
                'itemsUrl' => route('settings.profile.items'),
                'colors' => ProfileMarkupRenderer::COLORS,
            ],
            'birth_day' => $profile?->birth_date?->day,
            'birth_month' => $profile?->birth_date?->month,
            'birth_year' => $profile?->birth_date?->year,
            'months' => array_values((array) __('ui.months')),
            'years' => range((int) now()->year, (int) now()->year - 100),
        ];

        return $page;
    }

    private function base(string $tab, string $title): array
    {
        $labels = [];
        foreach ([
            'game_settings', 'profile', 'settings_sections', 'settings_saved', 'profile_saved',
            'settings_refresh_failed', 'connection_failed',
            'language', 'language_hint', 'chat_time_mode', 'chat_time_mode_hint', 'chat_timezone', 'chat_timezone_hint', 'chat_timezone_invalid',
            'server_time', 'local_time',
            'chat', 'chat_keep_private_recipient', 'chat_keep_private_recipient_hint', 'chat_sound_enabled', 'chat_sound_enabled_hint', 'volume', 'volume_hint',
            'sound_mention', 'sound_mention_hint', 'sound_private', 'sound_private_hint',
            'clan', 'sound_clan_hint', 'sound_trade', 'sound_trade_hint',
            'mute_open_chat', 'mute_open_chat_hint',
            'event_sounds', 'sound_battle', 'sound_battle_hint', 'sound_dungeon', 'sound_dungeon_hint',
            'sound_mail', 'sound_mail_hint', 'sound_gathering', 'sound_gathering_hint',
            'loot', 'auto_loot', 'auto_loot_hint', 'auto_loot_requires_premium',
            'security', 'password_hint', 'change_password',
            'interface', 'show_map', 'show_map_hint', 'show_hotbar', 'show_hotbar_hint',
            'map_side', 'map_side_hint', 'map_right', 'map_left',
            'show_item_tooltips', 'show_item_tooltips_hint', 'weather_effects', 'weather_effects_hint', 'battle_monster_images', 'battle_monster_images_hint', 'catch_up_actions', 'catch_up_actions_hint',
            'low_health_warning', 'low_health_warning_hint',
            'hotkeys', 'hotkeys_note', 'hotkeys_hint', 'hotkeys_press_key', 'hotkeys_reset',
            'hotkeys_save_reminder', 'hotkeys_magic', 'hotkeys_magic_note', 'hotkeys_magic_empty',
            'hotkeys_reset_all', 'hidden_players_maps', 'hidden_players_maps_hint', 'hidden_players_maps_note',
            'preview_sound', 'no_sound', 'save_changes', 'settings_note', 'close',
            'real_name', 'birth_date', 'birth_day', 'birth_month', 'birth_year',
            'residence', 'motto', 'about', 'notes', 'notes_hint', 'markup_bold', 'markup_italic', 'markup_underline', 'markup_strike', 'markup_color', 'markup_list', 'markup_item', 'markup_preview', 'markup_edit', 'markup_choose_item', 'markup_no_items', 'markup_loading', 'markup_hint', 'save', 'cancel_action',
            'current_password', 'new_password', 'confirm_password', 'password_mismatch',
            'saving', 'password_changed', 'password_failed', 'session_expired',
            'too_many_attempts', 'login_again',
        ] as $key) {
            $labels[$key] = __('ui.'.$key);
        }
        $labels['preview_sound_label'] = __('ui.preview_sound_label', ['label' => ':label']);
        $labels['hotkeys_taken'] = __('ui.hotkeys_taken', ['action' => ':action']);
        $labels['tutorialTitle'] = __('character_tutorial.settings_title');
        $labels['tutorialHint'] = __('character_tutorial.settings_hint');
        $labels['repeatTutorial'] = __('character_tutorial.repeat');

        $telegram = [];
        foreach ([
            'description', 'linked', 'connect', 'preparing', 'link_failed', 'unlink', 'unlinked',
            'unavailable', 'open_bot', 'refresh_hint',
        ] as $key) {
            $telegram[$key] = __('telegram.'.$key);
        }

        return [
            'tab' => $tab,
            'title' => $title,
            'labels' => $labels,
            'telegramLabels' => $telegram,
            'routes' => [
                'settings' => route('settings'),
                'profile' => route('settings.profile'),
                'update' => route('settings.update'),
                'profileUpdate' => route('settings.profile.update'),
                'passwordUpdate' => route('settings.password.update'),
                'telegramLink' => route('telegram.link'),
                'telegramUnlink' => route('telegram.unlink'),
                'game' => route('game'),
            ],
            'tabs' => [
                ['key' => 'game', 'label' => __('ui.game_settings'), 'url' => route('settings')],
                ['key' => 'profile', 'label' => __('ui.profile'), 'url' => route('settings.profile')],
            ],
        ];
    }

    private function hotkeyLabel(string $action): string
    {
        return str_starts_with($action, 'hotbar_')
            ? __('ui.hotkey_hotbar', ['n' => substr($action, 7)])
            : __('ui.hotkey_'.$action);
    }
}
