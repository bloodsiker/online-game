@php
    $chatMode = $gameSettings['chat_time_mode'] ?? 'server';
    $chatTimezone = $gameSettings['chat_timezone'] ?? 'Europe/Kyiv';
    $chatTimezoneOptions = [];
    $chatTimezoneNow = now();

    foreach (array_unique(array_merge(DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), ['UTC'])) as $timezoneId) {
        try {
            $offset = (new DateTimeZone($timezoneId))->getOffset($chatTimezoneNow);
            $absoluteOffset = abs($offset);
            $offsetLabel = sprintf('UTC%s%02d:%02d', $offset < 0 ? '−' : '+', intdiv($absoluteOffset, 3600), intdiv($absoluteOffset % 3600, 60));
            $chatTimezoneOptions[] = ['id' => $timezoneId, 'offset' => $offset, 'label' => $offsetLabel.' — '.$timezoneId];
        } catch (Throwable) {
            continue;
        }
    }

    if (! collect($chatTimezoneOptions)->contains('id', $chatTimezone)) {
        $fixedOffset = preg_match('/^([+-])(\d{2}):(\d{2})$/', $chatTimezone, $matches)
            ? (($matches[1] === '-' ? -1 : 1) * ((int) $matches[2] * 3600 + (int) $matches[3] * 60))
            : 0;
        $chatTimezoneOptions[] = ['id' => $chatTimezone, 'offset' => $fixedOffset, 'label' => 'UTC'.$chatTimezone];
    }

    usort($chatTimezoneOptions, static fn (array $left, array $right): int => [$left['offset'], $left['id']] <=> [$right['offset'], $right['id']]);
@endphp

<style>
    .chat-time-settings-field { display: block; margin: 0 0 10px; color: #795b48; font-weight: bold; }
    .chat-time-settings-field[hidden] { display: none !important; }
    .chat-time-settings-field > span { display: block; margin-bottom: 4px; }
    .chat-time-settings-field select { box-sizing: border-box; width: 100%; min-height: 25px; padding: 3px 5px; border: 1px solid #ad895c; color: #6c382c; background: #fff1c9; font: 11px Tahoma, Arial, sans-serif; }
    .chat-time-settings-error { margin: 8px 0 0; color: #a4150c; text-align: center; }
    .chat-time-settings-error[hidden] { display: none; }
</style>

<div id="chat-time-settings-overlay" class="error_div" style="display:none;z-index:1022;" onclick="closeChatTimeSettings()"></div>
<div id="chat-time-settings-modal" role="dialog" aria-modal="true" aria-labelledby="chat-time-settings-title"
     style="display:none;position:fixed;z-index:1023;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:380px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title" id="chat-time-settings-title">{{ __('ui.chat_time_mode') }}</div>
                </div>
            </div>
            <button type="button" class="popup_global_close_btn" aria-label="{{ __('ui.close') }}" onclick="closeChatTimeSettings()" style="border:0;padding:0;"></button>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:12px 18px 8px;">
                    <label class="chat-time-settings-field" for="chat-time-settings-mode">
                        <span>{{ __('ui.chat_time_mode') }}</span>
                        <select id="chat-time-settings-mode">
                            <option value="server" @selected($chatMode === 'server')>{{ __('ui.server_time') }}</option>
                            <option value="local" @selected($chatMode === 'local')>{{ __('ui.local_time') }}</option>
                        </select>
                    </label>
                    <label class="chat-time-settings-field" id="chat-time-settings-timezone-wrap" for="chat-time-settings-timezone" @if($chatMode !== 'local') hidden @endif>
                        <span>{{ __('ui.chat_timezone') }}</span>
                        <select id="chat-time-settings-timezone">
                            @foreach($chatTimezoneOptions as $option)
                                <option value="{{ $option['id'] }}" @selected($option['id'] === $chatTimezone)>{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <p class="chat-time-settings-error" id="chat-time-settings-error" role="alert" hidden></p>
                    <div style="margin-top:10px;text-align:center;">
                        <b class="butt1 pointer"><b><input id="chat-time-settings-save" type="button" value="{{ __('ui.save') }}"></b></b>
                        <b class="butt1 pointer" style="margin-left:8px;"><b><input type="button" value="{{ __('ui.cancel') }}" onclick="closeChatTimeSettings()"></b></b>
                    </div>
                </div>
            </div>
        </div>
        <div class="popup-left-bottom">
            <div class="popup-right-bottom">
                <div class="popup-bottom-center"></div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const origin = window.location.origin;
        const settingsUrl = @json(route('settings.update', [], false));
        const csrfToken = @json(csrf_token());
        const errorText = @json(__('ui.chat_timezone_invalid'));
        const byId = (id) => document.getElementById(id);
        let current = { mode: @json($chatMode), timezone: @json($chatTimezone) };

        function syncTimezoneField() {
            byId('chat-time-settings-timezone-wrap').hidden = byId('chat-time-settings-mode').value !== 'local';
        }

        window.openChatTimeSettings = function (settings = current) {
            current = { ...current, ...settings };
            byId('chat-time-settings-mode').value = current.mode === 'local' ? 'local' : 'server';
            const timezoneSelect = byId('chat-time-settings-timezone');
            if (![...timezoneSelect.options].some((option) => option.value === current.timezone)) {
                const option = document.createElement('option');
                option.value = current.timezone;
                option.textContent = `UTC${current.timezone}`;
                timezoneSelect.add(option);
            }
            timezoneSelect.value = current.timezone;
            byId('chat-time-settings-error').hidden = true;
            syncTimezoneField();
            byId('chat-time-settings-overlay').style.display = 'block';
            byId('chat-time-settings-modal').style.display = 'block';
            byId('chat-time-settings-mode').focus();
        };

        window.closeChatTimeSettings = function () {
            byId('chat-time-settings-modal').style.display = 'none';
            byId('chat-time-settings-overlay').style.display = 'none';
        };

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && byId('chat-time-settings-modal').style.display !== 'none') window.closeChatTimeSettings();
        });
        byId('chat-time-settings-mode').addEventListener('change', syncTimezoneField);
        byId('chat-time-settings-save').addEventListener('click', async () => {
            const button = byId('chat-time-settings-save');
            const error = byId('chat-time-settings-error');
            const next = {
                mode: byId('chat-time-settings-mode').value,
                timezone: byId('chat-time-settings-timezone').value,
            };
            button.disabled = true;
            error.hidden = true;
            try {
                const response = await fetch(settingsUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ chat_time_mode: next.mode, chat_timezone: next.timezone }),
                });
                const data = await response.json();
                if (!response.ok || !data.ok) throw new Error(data.message || errorText);
                current = next;
                document.getElementById('chat-frame')?.contentWindow?.postMessage({
                    type: 'chatTimeSettingsUpdated', mode: next.mode, timezone: next.timezone,
                }, origin);
                window.closeChatTimeSettings();
            } catch (exception) {
                error.textContent = exception.message || errorText;
                error.hidden = false;
            } finally {
                button.disabled = false;
            }
        });
    })();
</script>
