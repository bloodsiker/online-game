@php
    $buying = $action === 'purchase';
    $formId = 'trade-'.$action.'-'.$entry['goodId'];
    $canTrade = $entry['canTrade'];
@endphp
<tr><td>
    <table class="coll w100 p10h p6v brd2-all trade-row"><tbody><tr class="bg_l">
        <td width="60">
            <div class="relic-frame">
                <a href="{{ $entry['infoUrl'] }}" data-id="{{ $entry['itemId'] }}" target="_blank" rel="noopener">
                    <img class="relic-img" src="{{ $entry['image'] }}" alt="{{ $entry['name'] }}">
                </a>
            </div>
        </td>
        <td>
            <div class="trade-item-title">
                <a class="relic-name" href="{{ $entry['infoUrl'] }}" style="color:{{ $entry['color'] }}" data-id="{{ $entry['itemId'] }}" target="_blank" rel="noopener">{{ $entry['name'] }}</a>
            </div>
            <div class="trade-item-detail">{{ $entry['detail'] }}</div>
            <span class="relic-badge {{ $canTrade ? 'active' : 'inactive' }}">{{ $entry['badge'] }}</span>
        </td>
        <td align="center" width="140">
            <div>За 1 шт.: <b>{{ number_format($entry['price'], 0, '', ' ') }}</b> монет</div>
            @unless($buying)<div>Опыт: <b>+{{ $entry['experience'] }}</b> за шт.</div>@endunless
            <div>{{ $buying ? 'В наличии:' : 'В рюкзаке:' }} <b class="redd">{{ $entry['available'] }}</b> шт.</div>
        </td>
        <td align="center" width="110">
            <div class="cart-amount-sell-price {{ $canTrade ? '' : 'disabled' }}">
                <span class="cart-amount-input-cont"><span class="b-input"><span class="b-input__inner">
                    <span class="arrow left left-disabled" data-trade-step="-1" title="Уменьшить количество"></span>
                    <span class="arrow right {{ $entry['max'] <= 1 ? 'right-disabled' : '' }}" data-trade-step="1" title="Увеличить количество"></span>
                    <input type="text" inputmode="numeric" name="quantity" value="1" form="{{ $formId }}" class="cart_amount_sell_input trade-count" data-max="{{ $entry['max'] }}" data-price="{{ $entry['price'] }}" autocomplete="off" aria-label="Количество" @disabled(!$canTrade)>
                </span></span></span>
            </div>
            <div>= <b class="redd trade-total">{{ number_format($entry['price'], 0, '', ' ') }}</b> монет</div>
        </td>
        <td align="right" width="80">
            <form id="{{ $formId }}" method="post" action="{{ $tradePage['actionUrl'] }}">
                @csrf
                <input type="hidden" name="request_key" value="{{ (string) Illuminate\Support\Str::uuid() }}">
                <input type="hidden" name="trade_good_id" value="{{ $entry['goodId'] }}">
                <span class="butt1 pointer trade-action {{ $canTrade ? '' : 'disabled' }}"><span><input type="submit" value="{{ $buying ? 'Купить' : 'Продать' }}" @disabled(!$canTrade)></span></span>
            </form>
        </td>
    </tr></tbody></table>
</td></tr>
