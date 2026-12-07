<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $point->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    @include('partials.image-tabs-fix')
    <style>
        html, body { height: 100%; margin: 0; font: 11px Tahoma, Arial, sans-serif; }
        .holiday-shell { min-height: 100%; }
        .holiday-body { padding: 8px 10px; background: url('/img/bg/tbl-usi_bg.gif') repeat; }
        .holiday-tab { padding: 0 5px 4px; white-space: nowrap; }
        .holiday-tab--active { background: url('/img/bg/btn/btn-cent2.gif') center top repeat-x; }
        .holiday-tab--exit { background: url('/img/bg/btn/btn-cent1.gif') center top repeat-x; }
        .holiday-summary { width: 100%; padding: 4px 10px; border: 1px solid #db9f73; box-sizing: border-box; background: url('/img/bg/info/bg_l.gif') repeat; color: #461c0b; }
        .holiday-summary h1 { margin: 0; font-size: 12px; }

        .holiday-inset { margin-top: 10px; }
        .common-inset-tl { background: url('/main/images/common-inset-tl.png') no-repeat; }
        .common-inset-tr { background: url('/main/images/common-inset-tr.png') no-repeat; }
        .common-inset-bl { background: url('/main/images/common-inset-bl.png') no-repeat; }
        .common-inset-br { background: url('/main/images/common-inset-br.png') no-repeat; }
        .common-inset-t { background: url('/main/images/common-inset-t.png') repeat-x; }
        .common-inset-b { background: url('/main/images/common-inset-b.png') repeat-x; }
        .common-inset-l { background: url('/main/images/common-inset-l.png') repeat-y; }
        .common-inset-r { background: url('/main/images/common-inset-r.png') repeat-y; }
        .common-inset-bg { background: #ffffd6; }

        .holiday-campaign { padding: 5px 12px 9px; text-align: center; color: #49382d; }
        .holiday-campaign h2 { margin: 0 0 8px; padding-bottom: 6px; border-bottom: 1px solid #db9f73; font-size: 13px; color: #8d2616; }
        .holiday-campaign p { margin: 6px 0 10px; }
        .holiday-options { min-width: 0; margin: 0 0 12px; padding: 0; border: 0; }
        .holiday-options legend { margin: 0 auto 8px; padding: 0; color: #8d2616; font-weight: bold; }
        .holiday-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
        .holiday-option {
            display: grid;
            box-sizing: border-box;
            width: min(100%, 166px);
            min-height: 110px;
            justify-items: center;
            align-content: start;
            gap: 5px;
            padding: 8px;
            border: 1px solid #ba875b;
            border-radius: 5px;
            background: url('/img/bg/common-bg.png') repeat;
            color: #461c0b;
        }
        label.holiday-option { cursor: pointer; }
        .holiday-option--received { align-content: center; border-color: #a45822; }
        label.holiday-option:hover, .holiday-option:has(input:checked) { border-color: #a45822; box-shadow: inset 0 0 0 1px #e3b360; }
        .holiday-option:focus-within { outline: 2px solid #7d390e; outline-offset: 2px; }
        .holiday-option input { accent-color: #8d2616; }
        .holiday-icon { display: grid; width: 72px; height: 71px; place-items: center; background: url('/main/images/user-reward-frame.png') no-repeat; }
        .holiday-icon img { object-fit: contain; }
        .holiday-message { margin: 10px auto 0; padding: 5px 8px; border: 1px solid #247327; color: #247327; text-align: center; }
        .holiday-message--error { border-color: #8d2616; color: #8d2616; }
    </style>
</head>
<body>
<table class="holiday-shell" width="100%" height="100%" border="0" cellspacing="0" cellpadding="0" role="presentation">
    <tbody>
    <tr height="22">
        <td width="20" class="tbl-shp-sml lt"><b></b></td>
        <td class="tbl-shp-sml tt">
            <table width="100%" border="0" cellspacing="0" cellpadding="0" role="presentation">
                <tbody><tr height="21">
                    <td width="19"><img src="/img/bg/btn/btn-left2.gif" width="19" height="21" alt=""></td>
                    <td width="1%" class="holiday-tab holiday-tab--active"><a class="btn_2" href="{{ route('holiday_gifts.point', $point->id) }}" aria-current="page">{{ $point->name }}</a></td>
                    <td width="19"><img src="/img/bg/btn/btn-right2.gif" width="19" height="21" alt=""></td>
                    <td></td>
                    <td width="19"><img src="/img/bg/btn/btn-left1.gif" width="19" height="21" alt=""></td>
                    <td width="1%" class="holiday-tab holiday-tab--exit"><a class="btn_1" href="{{ route('location') }}">{{ __('Выход') }}</a></td>
                    <td width="19"><img src="/img/bg/btn/btn-right1.gif" width="19" height="21" alt=""></td>
                </tr></tbody>
            </table>
        </td>
        <td width="20" class="tbl-shp-sml rt"><b></b></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls">&nbsp;</td>
        <td class="tbl-usi_bg holiday-body" valign="top">
            <main>
                <div class="holiday-summary"><h1>{{ $point->name }}</h1></div>
                <div id="holiday-gifts-app">
                @if($errors->any())
                    <p class="holiday-message holiday-message--error" role="alert">{{ $errors->first() }}</p>
                @elseif(session('message') && ! $claims->contains(fn ($claim) => session('message') === __('holiday_gifts.received', ['name' => $claim->gift_name])))
                    <p class="holiday-message" role="status">{{ session('message') }}</p>
                @endif
                @forelse($campaigns as $campaign)
                    <x-game.inset-frame class="holiday-inset">
                        <section class="holiday-campaign">
                            <h2>{{ $campaign->name }}</h2>
                            @if($campaign->description)<p>{{ $campaign->description }}</p>@endif
                            @if($claim = $claims->get($campaign->id))
                                <p class="holiday-message" role="status">{{ __('holiday_gifts.received', ['name' => $claim->gift_name]) }}</p>
                                @php
                                    $receivedGift = $receivedCards->get($campaign->id);
                                @endphp
                                <div class="holiday-grid">
                                    <article class="holiday-option holiday-option--received" data-id="{{ $receivedGift['id'] }}">
                                        @include('holiday-gifts.option-art', ['giftName' => $receivedGift['name'], 'giftImage' => $receivedGift['image']])
                                    </article>
                                </div>
                            @elseif($campaign->options->isNotEmpty())
                                <p>{{ __('holiday_gifts.opens_at', ['date' => $campaign->opens_at->format('d.m.Y H:i')]) }}</p>
                                <form method="post" action="{{ route('holiday_gifts.claim', [$point->id, $campaign->id]) }}">
                                    @csrf
                                    @php($multiple = $campaign->options->count() > 1)
                                    <fieldset class="holiday-options">
                                        @if($multiple)<legend>{{ __('holiday_gifts.choose') }}</legend>@endif
                                        <div class="holiday-grid">
                                            @foreach($campaign->options as $gift)
                                                @if($multiple)
                                                    <label class="holiday-option" data-id="{{ $gift->id }}">
                                                        <input type="radio" name="gift" value="{{ $gift->id }}" required>
                                                        @include('holiday-gifts.option-art', ['giftName' => $gift->name, 'giftImage' => $gift->image ? asset($gift->image) : null])
                                                    </label>
                                                @else
                                                    <div class="holiday-option" data-id="{{ $gift->id }}" tabindex="0">
                                                        <input type="hidden" name="gift" value="{{ $gift->id }}">
                                                        @include('holiday-gifts.option-art', ['giftName' => $gift->name, 'giftImage' => $gift->image ? asset($gift->image) : null])
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </fieldset>
                                    <span class="butt1 pointer"><span><input class="grnn" type="submit" value="{{ __('holiday_gifts.claim') }}"></span></span>
                                </form>
                            @else
                                <p>{{ __('holiday_gifts.unavailable') }}</p>
                            @endif
                        </section>
                    </x-game.inset-frame>
                @empty
                    <x-game.inset-frame class="holiday-inset">
                        <p class="holiday-campaign">{{ __('holiday_gifts.no_events') }}</p>
                    </x-game.inset-frame>
                @endforelse
                </div>
            </main>
        </td>
        <td class="tbl-shp-sides rs">&nbsp;</td>
    </tr>
    <tr height="18">
        <td class="tbl-shp-sml lb"><b></b></td>
        <td class="tbl-shp-sml bb">&nbsp;</td>
        <td class="tbl-shp-sml rb"><b></b></td>
    </tr>
    </tbody>
</table>
<div id="artifact_alt" style="width:300px;display:none;position:fixed;z-index:10000001"></div>
{!! $itemTooltipScript !!}
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
<script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
<script id="holiday-gifts-data" type="application/json">{!! \Illuminate\Support\Js::encode($page) !!}</script>
@vite('resources/js/holiday-gifts/app.js')
</body>
</html>
