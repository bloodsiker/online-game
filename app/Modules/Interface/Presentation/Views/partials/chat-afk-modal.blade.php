@php
    $afkUser = auth()->user();
    $afkMaxLength = \App\Modules\Chat\Application\Services\ChatAfkService::MESSAGE_MAX_LENGTH;
@endphp

<style>
    .chat-afk-field { display: block; margin: 0 0 10px; color: #795b48; font-weight: bold; }
    .chat-afk-field > span { display: block; margin-bottom: 4px; }
    .chat-afk-field textarea { box-sizing: border-box; width: 100%; min-height: 54px; padding: 4px 6px; border: 1px solid #ad895c; color: #6c382c; background: #fff1c9; font: 11px Tahoma, Arial, sans-serif; resize: vertical; }
    /* Как в «Настройках»: строка с подписью слева и игровым чекбоксом справа. */
    .chat-afk-toggle { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 24px; margin: 0 0 10px; color: #795b48; font-weight: bold; }
    .chat-afk-toggle label { flex: 1; cursor: pointer; }
    .chat-afk-checkbox { flex: 0 0 24px; width: 24px; height: 23px; margin: 0; border: 0; background: url('{{ asset('main/images/gui/gui-checkbox.png') }}') no-repeat 0 -23px; appearance: none; -webkit-appearance: none; cursor: pointer; }
    .chat-afk-checkbox:checked { background-position: 0 0; }
    .chat-afk-checkbox:focus-visible { outline: 1px solid #9c6c3b; border-radius: 4px; }
    .chat-afk-hint { margin: -4px 0 10px; color: #8d7563; font-size: 10px; }
    .chat-afk-error { margin: 8px 0 0; color: #a4150c; text-align: center; }
    .chat-afk-error[hidden] { display: none; }
</style>

<div id="chat-afk-overlay" class="error_div" style="display:none;z-index:1022;" onclick="closeChatAfkSettings()"></div>
<div id="chat-afk-modal" role="dialog" aria-modal="true" aria-labelledby="chat-afk-title"
     style="display:none;position:fixed;z-index:1023;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:380px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title" id="chat-afk-title">{{ __('Режим АФК') }}</div>
                </div>
            </div>
            <button type="button" class="popup_global_close_btn" aria-label="{{ __('ui.close') }}" onclick="closeChatAfkSettings()" style="border:0;padding:0;"></button>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content" style="padding:12px 18px 8px;">
                    <div class="chat-afk-toggle">
                        <label for="chat-afk-enabled">{{ __('Режим АФК включён') }}</label>
                        <input type="checkbox" id="chat-afk-enabled" class="chat-afk-checkbox">
                    </div>
                    <label class="chat-afk-field" for="chat-afk-message">
                        <span>{{ __('Сообщение для автоответа') }}</span>
                        <textarea id="chat-afk-message" maxlength="{{ $afkMaxLength }}" placeholder="{{ __('Отошёл, скоро вернусь') }}"></textarea>
                    </label>
                    <p class="chat-afk-hint">{{ __('Автоответ получат те, кто напишет вам в приват. Режим выключится сам, как только вы сделаете любое действие в игре.') }}</p>
                    <p class="chat-afk-error" id="chat-afk-error" role="alert" hidden></p>
                    <div style="margin-top:10px;text-align:center;">
                        <b class="butt1 pointer"><b><input id="chat-afk-save" type="button" value="{{ __('ui.save') }}"></b></b>
                        <b class="butt1 pointer" style="margin-left:8px;"><b><input type="button" value="{{ __('ui.cancel') }}" onclick="closeChatAfkSettings()"></b></b>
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
        const afkUrl = @json(route('chat.afk.update', [], false));
        const csrfToken = @json(csrf_token());
        const errorText = @json(__('Не удалось сохранить режим АФК. Попробуйте ещё раз.'));
        const byId = (id) => document.getElementById(id);
        let current = { enabled: @json($afkUser?->afk_since !== null), message: @json($afkUser?->afk_message) };
        window.chatAfkViewerId = @json((int) ($afkUser?->id ?? 0));

        function pushToChat() {
            document.getElementById('chat-frame')?.contentWindow?.postMessage({
                type: 'chatAfkUpdated', enabled: current.enabled, message: current.message,
            }, origin);
        }

        // Состояние меняется и извне (команда /afk, автоотключение при действии) — держим модалку и кнопку в синхроне.
        window.syncChatAfkState = function (state) {
            current = { enabled: !!state.enabled, message: state.message ?? null };
            pushToChat();
        };

        window.openChatAfkSettings = function () {
            byId('chat-afk-enabled').checked = current.enabled;
            byId('chat-afk-message').value = current.message || '';
            byId('chat-afk-error').hidden = true;
            byId('chat-afk-overlay').style.display = 'block';
            byId('chat-afk-modal').style.display = 'block';
            byId('chat-afk-message').focus();
        };

        window.closeChatAfkSettings = function () {
            byId('chat-afk-modal').style.display = 'none';
            byId('chat-afk-overlay').style.display = 'none';
        };

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && byId('chat-afk-modal').style.display !== 'none') window.closeChatAfkSettings();
        });
        byId('chat-afk-save').addEventListener('click', async () => {
            const button = byId('chat-afk-save');
            const error = byId('chat-afk-error');
            button.disabled = true;
            error.hidden = true;
            try {
                const response = await fetch(afkUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ enabled: byId('chat-afk-enabled').checked, message: byId('chat-afk-message').value }),
                });
                const data = await response.json();
                if (!response.ok || !data.ok) throw new Error(data.message || errorText);
                window.syncChatAfkState(data.afk);
                window.closeChatAfkSettings();
            } catch (exception) {
                error.textContent = exception.message || errorText;
                error.hidden = false;
            } finally {
                button.disabled = false;
            }
        });
    })();
</script>
