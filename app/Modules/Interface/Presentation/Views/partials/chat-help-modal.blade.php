@php
    $chatHelpCommands = [
        ['code' => 'prv[Ник] текст', 'text' => __('Приватное сообщение игроку — его увидите только вы и он. Быстро вставить: кнопка со стрелкой рядом с ником в списке игроков.')],
        ['code' => 'to[Ник] текст', 'text' => __('Обращение к игроку в текущем канале. Быстро вставить: клик по нику в чате; повторный клик переключает на приват.')],
        ['code' => '/rand', 'text' => __('Бросить случайное число от 0 до 100 — результат увидят все в канале.')],
        ['code' => '/rand 1000', 'text' => __('Бросить случайное число от 0 до указанного (до 1 000 000).')],
        ['code' => '/afk текст', 'text' => __('Включить режим АФК с автоответом на приватные сообщения. «/afk» без текста выключает режим, если он включён.')],
        ['code' => '[[item_…]]', 'text' => __('Показать предмет в чате. Вставляется из рюкзака: меню предмета → «Отправить в чат».')],
    ];
    $chatHelpButtons = [
        ['name' => 'smile', 'text' => __('Смайлики — панель смайлов.')],
        ['name' => 'priv', 'text' => __('Приват — показывать только сообщения, адресованные вам.')],
        ['name' => 'afk', 'text' => __('АФК — включить или выключить режим АФК и задать текст автоответа.')],
        ['name' => 'refresh', 'text' => __('Обновить список игроков на локации.')],
    ];
@endphp

<style>
    .chat-help-list { margin: 0 0 10px; padding: 0; list-style: none; color: #795b48; }
    .chat-help-list li { display: grid; grid-template-columns: 118px 1fr; gap: 8px; align-items: start; padding: 4px 0; border-bottom: 1px dashed #d8c3a0; }
    .chat-help-list li:last-child { border-bottom: 0; }
    .chat-help-list code { color: #a4150c; font: bold 11px Tahoma, Arial, sans-serif; overflow-wrap: anywhere; }
    .chat-help-list--buttons li { grid-template-columns: 68px 1fr; align-items: center; }
    .chat-help-list--buttons img { display: block; width: 68px; height: 34px; }
    .chat-help-heading { margin: 0 0 4px; color: #a4150c; font-weight: bold; }
    .chat-help-body { max-height: min(60vh, 480px); overflow-y: auto; }
</style>

<div id="chat-help-overlay" class="error_div" style="display:none;z-index:1022;" onclick="closeChatHelp()"></div>
<div id="chat-help-modal" role="dialog" aria-modal="true" aria-labelledby="chat-help-title"
     style="display:none;position:fixed;z-index:1023;left:50%;top:50%;transform:translate(-50%,-50%);">
    <div class="popup_global_container" style="width:480px;max-width:calc(100vw - 24px);">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title" id="chat-help-title">{{ __('Команды чата') }}</div>
                </div>
            </div>
            <button type="button" class="popup_global_close_btn" aria-label="{{ __('ui.close') }}" onclick="closeChatHelp()" style="border:0;padding:0;"></button>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content chat-help-body" style="padding:12px 18px 8px;">
                    <p class="chat-help-heading">{{ __('Команды') }}</p>
                    <ul class="chat-help-list">
                        @foreach($chatHelpCommands as $command)
                            <li><code>{{ $command['code'] }}</code><span>{{ $command['text'] }}</span></li>
                        @endforeach
                    </ul>
                    <p class="chat-help-heading">{{ __('Кнопки') }}</p>
                    <ul class="chat-help-list chat-help-list--buttons">
                        @foreach($chatHelpButtons as $button)
                            <li><img src="{{ asset('img/bg/chat/'.$button['name'].'-reg.gif') }}" alt=""><span>{{ $button['text'] }}</span></li>
                        @endforeach
                    </ul>
                    <div style="margin-top:6px;text-align:center;">
                        <b class="butt1 pointer"><b><input type="button" value="{{ __('ui.close') }}" onclick="closeChatHelp()"></b></b>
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
        const byId = (id) => document.getElementById(id);

        window.openChatHelp = function () {
            byId('chat-help-overlay').style.display = 'block';
            byId('chat-help-modal').style.display = 'block';
        };

        window.closeChatHelp = function () {
            byId('chat-help-modal').style.display = 'none';
            byId('chat-help-overlay').style.display = 'none';
        };

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && byId('chat-help-modal').style.display !== 'none') window.closeChatHelp();
        });
    })();
</script>
