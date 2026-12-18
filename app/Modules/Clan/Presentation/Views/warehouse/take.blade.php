<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Хранилище клана') }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <style>
        * { font-family: Tahoma, Geneva, sans-serif; font-size: 12px; }
        table.coll { border-collapse: collapse; border-spacing: 0; }
        .brd2-all { border: 1px solid #db9f73; }
        .brd2-top { border-top: 1px solid #db9f73; }
        .brd2, .brd2 td { border: 1px solid #db9f73; }
        .w100 { width: 100%; }
        .p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
        .p2v, .p2v td { padding-top: 2px; padding-bottom: 2px; }
        .regblk, .regblk * { color: #49382d; }
        .bg_l { background-image: url(/img/bg/bg_l.gif); }
        .p6h, .p6h td { padding-left: 6px; padding-right: 6px; }
        .pointer, .pointer input { cursor: pointer; }
        .btn_1 { color: #461c0b !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .btn_2 { color: #ffe9ba !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .depositor-label { font-size: 12px; color: #888; margin-top: 2px; }
    </style>

    {!! $playerStatsScript !!}
    {!! $itemTooltipScript !!}

    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    @include('item::partials.socket-styles')
</head>
<body leftmargin="0" rightmargin="0">

<table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0">
    <tbody>
    <tr height="22">
        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
        <td class="tbl-shp-sml tt" valign="top" align="left">
            @include('clan.warehouse._tabs', ['activeTab' => 'take'])
        </td>
        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls">&nbsp;</td>
        <td class="tbl-usi_bg" valign="top" align="left" style="padding: 10px 6px">

            <table class="coll w100 p10h p2v brd2-all" border="0" width="100%">
                <tbody>
                <tr class="bg_l">
                    <td align="left" nowrap="">
                        <b>{{ __('Клан:') }}</b> {{ $clan->name }}
                    </td>
                    <td align="right" nowrap="">
                        <b>{{ __('Вместимость хранилища:') }}</b>
                        <b class="redd">{{ $countInWarehouse }}/{{ $clan->warehouse_capacity }}</b>
                    </td>
                </tr>
                </tbody>
            </table>

            <br>

            <form action="{{ route('clan.warehouse.take', ['id' => $clanWarehouse->id]) }}" method="post">
                {{ csrf_field() }}
                <table class="coll w100 brd2-all" border="0" id="item_list">
                    <colgroup>
                        <col width="70">
                        <col width="80">
                        <col width="50">
                        <col class="p6h">
                        <col width="120">
                    </colgroup>
                    <tbody>
                    <tr height="17" class="bg_l">
                        <td class="brd2-top brd2" align="center">
                            <b class="butt2 pointer" style="margin-bottom: 3px"><b><input value="{{ __('забрать') }}" type="submit" class="sell-item"></b></b>
                        </td>
                        <td class="brd2-top brd2" align="center">{{ __('К-во (шт)') }}</td>
                        <td class="brd2-top brd2" align="center"></td>
                        <td class="brd2-top brd2" align="center">{{ __('Предмет') }}</td>
                        <td class="brd2-top brd2" align="center">{{ __('Владелец') }}</td>
                    </tr>
                    @forelse($warehouseItems as $wItem)
                        <tr height="17" class="brd2-top brd2" align="center">
                            <td nowrap="" align="center" class="sell-item-checkbox">
                                <label for="chk-{{ $wItem->id }}">
                                    <input type="checkbox" class="input-custom" name="item[{{ $wItem->id }}][selected]" value="1" id="chk-{{ $wItem->id }}">
                                    <span class="custom-checkbox"></span>
                                </label>
                            </td>
                            <td nowrap="">
                                <div class="cart-amount-sell-price">
                                    <span class="cart-amount-input-cont">
                                        <span class="b-input">
                                            <span class="b-input__inner">
                                                <span class="arrow left @if($wItem->count === 1) left-disabled @endif" onclick="shopItemCounter(this);" title="{{ __('Уменьшить кол-во') }}"></span>
                                                <span class="arrow right right-disabled" onclick="shopItemCounter(this);" title="{{ __('Увеличить кол-во') }}"></span>
                                                <input type="text" data-id="{{ $wItem->id }}" data-max="{{ $wItem->count }}" name="item[{{ $wItem->id }}][count]" value="{{ $wItem->count }}" class="cart_amount_sell_input count_sell" autocomplete="off">
                                            </span>
                                        </span>
                                    </span>
                                </div>
                            </td>
                            <td class="brd2-top brd2" style="padding: 0" width="60" height="60">
                                <div class="warehouse-icon" style="background: url('{{ $wItem->item->itemInfo->image }}'); background-size: cover; width: 60px; height: 60px; position: relative;">
                                    @include('item::partials.socket-indicators', ['sockets' => $tooltips[$wItem->item->id]['socketIndicators'] ?? [], 'runes' => $tooltips[$wItem->item->id]['runeIndicators'] ?? []])
                                    <table width="60" height="60" cellpadding="0" cellspacing="0" border="0" style="position: absolute; z-index: 10;">
                                        <tbody>
                                        <tr>
                                            <td data-id="{{ $wItem->item->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" valign="bottom">
                                                &nbsp;
                                            </td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                            <td align="left">
                                <a href="{{ route('items.info', ['id' => $wItem->item->id]) }}" style="color:#666666" class="b">{{ $wItem->item->getNameWithTreasureTerritory() }}</a>
                                <br>
                                <span title="{{ __('Тип предмета') }}">
                                    <img src="{{ asset('img/icon/tbl-shp_item-icon.gif') }}" width="11" height="10" align="absmiddle"> {{ $wItem->item->itemInfo->getTypeName() }}
                                </span>
                            </td>
                            <td align="center">
                                <span class="depositor-label" title="{{ __('Положил:') }} {{ $wItem->depositor->name }}">
                                    {{ $wItem->depositor->name }}<br>
                                    <span style="font-size:11px;color:#aaa;">{{ $wItem->created_at->format('d.m.Y H:i') }}</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" align="center" style="padding: 10px;">{{ __('Хранилище клана пусто') }}</td>
                        </tr>
                    @endforelse
                    <tr height="17" class="bg_l">
                        <td class="brd2-top brd2" align="center">
                            <b class="butt2 pointer" style="margin-bottom: 3px"><b><input value="{{ __('забрать') }}" type="submit" class="sell-item"></b></b>
                        </td>
                        <td class="brd2-top brd2" align="center">{{ __('К-во (шт)') }}</td>
                        <td class="brd2-top brd2" align="center"></td>
                        <td class="brd2-top brd2" align="center">{{ __('Предмет') }}</td>
                        <td class="brd2-top brd2" align="center">{{ __('Владелец') }}</td>
                    </tr>
                    </tbody>
                </table>
            </form>
        </td>
        <td class="tbl-shp-sides rs">&nbsp;</td>
    </tr>
    <tr height="18">
        <td width="20" align="right" valign="top" class="tbl-shp-sml lb"><b></b></td>
        <td class="tbl-shp-sml bb" valign="top" align="center">&nbsp;</td>
        <td width="20" align="left" valign="top" class="tbl-shp-sml rb"><b></b></td>
    </tr>
    </tbody>
</table>

<script>
    function shopItemCounter(el) {
        if (el.classList.contains('left-disabled') || el.classList.contains('right-disabled')) return false;
        let left = el, right = el;
        if (el.classList.contains('left')) right = el.nextElementSibling;
        else left = el.previousElementSibling;
        const input = el.parentElement.querySelector('input');
        const max = parseInt(input.dataset.max) || Infinity;
        let value = shopCounterValue(input);
        if (el === left) { if (value > 1) value--; }
        else { if (value < max) value++; }
        input.value = value;
        shopChangeCounter(input);
        return true;
    }

    function shopCounterValue(el) {
        return Math.min(Math.max(1, parseInt(el.value) || 1), parseInt(el.dataset.max) || Infinity);
    }

    function shopChangeCounter(el) {
        const value = shopCounterValue(el);
        const max = parseInt(el.dataset.max) || Infinity;
        const container = el.closest('.b-input__inner');
        container.querySelector('.left').classList.toggle('left-disabled', value <= 1);
        container.querySelector('.right').classList.toggle('right-disabled', value >= max);
        el.value = value;
    }

    document.querySelectorAll('.cart_amount_sell_input').forEach(input => {
        input.addEventListener('input', function() { shopChangeCounter(this); });
        input.addEventListener('blur', function() { this.value = shopCounterValue(this); shopChangeCounter(this); });
    });


    @if (session()->has('message'))
        window.parent.showErrorIframe(@js(session('message')))
    @endif
</script>

</body>
</html>
