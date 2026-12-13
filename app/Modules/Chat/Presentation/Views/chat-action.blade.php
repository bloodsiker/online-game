<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Чат') }}</title>
    @vite('resources/js/chat/input.js')
</head>
<body>
@php
    $chatClockTime = now();
    $chatInputData = [
        'channel' => $channel->value,
        'csrfToken' => csrf_token(),
        'urls' => ['send' => route('chat.send')],
        'afk' => ['enabled' => auth()->user()?->afk_since !== null],
        'clock' => [
            'serverTimeMs' => $chatClockTime->getTimestampMs(),
            'timezone' => $gameSettings['chat_time_mode'] === 'local' ? $gameSettings['chat_timezone'] : 'UTC',
        ],
        'labels' => [
            'clockSettings' => __('Настройки времени чата'),
            'placeholder' => __('Введите сообщение...'),
            'send' => __('Отправить сообщение в чат'),
            'clear' => __('Очистить окно чата'),
            'smiles' => __('Смайлики'),
            'privateOnly' => __('Получать только сообщения адресованные вам'),
            'refresh' => __('Обновить список игроков в этой локации'),
            'afk' => __('Режим АФК: автоответ на приватные сообщения'),
            'help' => __('Команды чата'),
            'sendBusy' => __('Дождитесь отправки предыдущего сообщения.'),
            'sendFailed' => __('Не удалось отправить сообщение. Попробуйте ещё раз.'),
        ],
    ];
@endphp
<div id="chat-input-app"></div>
<script id="chat-input-data" type="application/json">{!! \Illuminate\Support\Js::encode($chatInputData) !!}</script>
</body>
</html>
