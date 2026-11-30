@foreach($rows as $key => [$label, $hint])
    @php($value = $characterStats['values'][$key])
    <div class="char-stat-row" @if($value['text'] === '') hidden @endif>
        <span class="char-stat-label">
            {{ $label }}
            <span class="char-stat-help-wrap" data-setting-hint="{{ $hint }}">
                <button type="button" class="char-stat-help" aria-label="{{ __('Что даёт: :stat', ['stat' => $label]) }}">?</button>
            </span>
        </span>
        <span class="char-stat-val" id="character-stat-{{ $key }}">
            <span data-character-fallback>{{ $value['text'] }} @include('player::partials.character-stat-modifiers')</span>
        </span>
    </div>
@endforeach
