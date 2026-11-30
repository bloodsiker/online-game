@foreach($value['modifiers'] as $modifier)
    <span class="char-stat-modifier char-stat-modifier--{{ $modifier['kind'] }}" @if($modifier['title']) title="{{ $modifier['title'] }}" @endif>{{ $modifier['text'] }}</span>
@endforeach
