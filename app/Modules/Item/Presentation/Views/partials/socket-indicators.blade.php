@if (!empty($sockets))
    <span class="item-sockets" aria-hidden="true">
        @foreach ($sockets as $socket)
            <span class="item-sockets__slot" style="--gem-color: {{ $socket['color'] }}"></span>
        @endforeach
    </span>
@endif
@if (!empty($runes))
    <span class="item-sockets item-sockets--runes" aria-hidden="true">
        @foreach ($runes as $rune)
            <span class="item-sockets__rune" style="--rune-color: {{ $rune['color'] }}"><span>ᛟ</span></span>
        @endforeach
    </span>
@endif
