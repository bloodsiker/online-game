{{--
    Полоса здоровья/маны участника после хода в логе боя, цифры — справа от полосы.
    $value — значение после хода, $max — максимум (может быть null), $kind — 'hp' | 'mp'.
--}}
@php
    $kind = $kind ?? 'hp';
    $max = (int) ($max ?? 0);
    $pct = $max > 0 ? (int) round(min(100, max(0, $value / $max * 100))) : null;
    $tone = match (true) {
        $kind === 'mp' => 'stat-bar--mp',
        $pct === null || $pct > 60 => 'stat-bar--high',
        $pct > 30 => 'stat-bar--mid',
        default => 'stat-bar--low',
    };
    $label = $kind === 'mp' ? __('Мана') : __('Здоровье');
@endphp
<div class="stat-line" title="{{ $label }}: {{ $value }}{{ $max > 0 ? '/'.$max.' ('.$pct.'%)' : '' }}">
    @if($pct !== null)
        <div class="stat-bar {{ $tone }}" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $max }}" aria-valuenow="{{ $value }}" aria-label="{{ $label }}: {{ $value }}/{{ $max }}">
            <div class="stat-bar__fill" style="width: {{ $pct }}%"></div>
        </div>
    @endif
    <span class="stat-num">({{ $value }}{{ $max > 0 ? '/'.$max : '' }})</span>
</div>
