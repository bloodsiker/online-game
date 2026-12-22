{{-- Простая страница «Стихии» без скриптов (?plain=1). Основной вид — Vue-компонент SmithElements. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Стихии') }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
</head>
<body>
@include('blacksmith::_tabs', ['activeTab' => 'elements'])
@if(session('message'))
    <p><b>{{ session('message') }}</b></p>
@endif
<table class="coll" width="100%" cellpadding="4">
    <tr><th align="left">{{ __('Предмет') }}</th><th align="left">{{ __('Стихии') }}</th><th align="left">{{ __('Вплавить') }}</th><th align="left">{{ __('Сброс') }}</th></tr>
    @forelse($items as $item)
        <tr valign="top">
            <td>{{ $item['name'] }}</td>
            <td>
                @if($item['element'])
                    <span style="color: {{ $item['element']['color'] }}">{{ $item['element']['label'] }} {{ $item['element']['amount'] }}</span>
                @endif
                @foreach($item['resists'] as $resist)
                    <span style="color: {{ $resist['color'] }}">{{ $resist['label'] }} {{ $resist['amount'] }}</span>
                @endforeach
                ({{ $item['total'] }}/{{ $item['cap'] }})
            </td>
            <td>
                @if($item['total'] < $item['cap'] && $stones !== [])
                    <form method="post" action="{{ route('blacksmith.elements.infuse', ['id' => $blacksmith->id]) }}">
                        @csrf
                        <input type="hidden" name="item_id" value="{{ $item['id'] }}">
                        <select name="stone_id">
                            @foreach($stones as $stone)
                                <option value="{{ $stone['id'] }}">{{ $stone['name'] }} ({{ $stone['count'] }})</option>
                            @endforeach
                        </select>
                        {{ __('Шанс:') }} {{ $item['chance'] }}%, {{ __('Цена:') }} {{ $item['cost'] }}
                        <button type="submit">{{ __('Вплавить') }}</button>
                    </form>
                @endif
            </td>
            <td>
                @if($item['total'] > 0)
                    <form method="post" action="{{ route('blacksmith.elements.reset', ['id' => $blacksmith->id]) }}">
                        @csrf
                        <input type="hidden" name="item_id" value="{{ $item['id'] }}">
                        <button type="submit">{{ __('Сбросить стихию') }} ({{ $item['resetCost'] }})</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="4">{{ __('Нет предметов') }}</td></tr>
    @endforelse
</table>
</body>
</html>
