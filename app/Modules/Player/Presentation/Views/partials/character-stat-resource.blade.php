@php
    $state = $characterStats[$resource];
    $percent = $state['max'] > 0 ? min(round($state['current'] * 100 / $state['max']), 100) : 0;
@endphp
<div id="character-resource-{{ $resource }}">
    <div data-character-fallback>
        <div class="char-resource-label">
            {{ $label }} <b class="char-resource-current--{{ $resource }}">{{ $state['current'] }}</b>
            / <b class="char-resource-max">{{ $state['max'] }}</b>
            @include('player::partials.character-stat-modifiers', ['value' => $state['details']])
        </div>
        <div class="char-bar-wrap char-resource-bar">
            <div class="char-bar-fill char-bar-{{ $resource }}" style="width:{{ $percent }}%"></div>
        </div>
    </div>
</div>
