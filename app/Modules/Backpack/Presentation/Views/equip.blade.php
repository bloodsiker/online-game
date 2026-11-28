<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('interface::partials.game-translations')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __("Игра") }}</title>
    <style>
        *{
            font-size: 11px;
        }
        html {
            height: 100%;
            overflow-y: auto;
            scrollbar-width: none;
        }
        body {
            height: 100%;
            margin: 0;
            overflow-y: auto;
            -ms-overflow-style: none;
            scrollbar-width: none;
            color: #000;
            font-family: Tahoma;
            font-size: 11px;
        }
        html::-webkit-scrollbar,
        body::-webkit-scrollbar {
            display: none;
        }
        a {
            color: #000000;
        }
        a:hover{
            color: #353434
        }
        .hero-itm {
            display: block;
            padding: 0;
            width: 60px;
            height: 60px;
            border: 0px;
        }
        td.itm {
            padding: 0px 10px 0px 0px;
            white-space: nowrap;
        }
        img.itm {
            width: 60px;
            height: 60px;
            border: 0px;
            margin: 0px 10px 0px 0px;
            padding: 0px;
            vertical-align: middle;
            border-right: 1px solid #CEBBAA;
        }
        .border {
            background-color: #CEBBAA;
        }
        .t0 {
            background: url({{ asset('img/bg/table-header2.jpg') }}) repeat-x top left;
            background-color: #EDD5C3;
        }
        .t1 {
            background: url({{ asset('img/bg/table-header.jpg') }}) repeat-x top left;
            background-color: #DFBBA3;
        }
        .l0 {
            background-color: #FFF8EA;
        }
        .l1 {
            background-color: #FFFBF5;
        }


        .tbl-shp-sides.ls, .tbl-shp-sides_0.ls {
            background-position: left top;
            background-repeat: repeat-y;
        }
        .tbl-shp-sides.rs, .tbl-shp-sides_0.rs {
            background-position: right top;
            background-repeat: repeat-y;
        }
        .tbl-shp-sml.rt, .tbl-shp-sml_0.rt {
            background-position: 0 -25px;
            height: 22px;
        }
        .tbl-shp-sml.tt, .tbl-shp-sml_0.tt {
            background-position: center -50px;
            background-repeat: repeat-x;
            height: 22px;
        }
        .tbl-shp-sml.lt, .tbl-shp-sml_0.lt {
            background-position: 0 0;
            height: 22px;
        }
        .tbl-shp-sml.lb, .tbl-shp-sml_0.lb {
            background-position: 0 -75px;
        }
        .tbl-shp-sml.bb, .tbl-shp-sml_0.bb {
            background-position: center -125px;
            background-repeat: repeat-x;
            height: 18px;
        }
        .tbl-shp-sml.rb, .tbl-shp-sml_0.rb {
            background-position: 0 -100px;
        }
        .tbl-shp-sml {
            background: url({{ asset('img/bg/tbl-shp-sml.png') }}) no-repeat;
            font-size: 0;
        }
        .tbl-shp-sides {
            background: url({{ asset('img/bg/tbl-shp-sides.png') }}) no-repeat;
            font-size: 0;
        }
        .tbl-usi_bg {
            background-image: url({{ asset('img/bg/tbl-usi_bg.gif') }});
            background-repeat: repeat;
        }



        .regcolor, .regcolor * {
            color: #955c4a;
        }
        .redd, .redd * {
            color: #BA0000 !important;
        }
        .btn_1 {
            color: #461c0b !important;
            text-decoration: none;
            font-weight: 700;
            font-size: 11px;
        }
        .btn_2 {
            color: #ffe9ba !important;
            text-decoration: none;
            font-weight: 700;
            font-size: 11px;
        }
        .item-put-off {
            border: 0;
            font-size: 11px;
            position: absolute;
            padding: 0;
            top: 21px;
            left: 0;
            text-align: center;
            background: url({{ asset('img/bg/backpack/slot_button.png') }}) center center / 100% 100% no-repeat;
            width: 60px;
            height: 13px;
            line-height: 11px;
            text-decoration: none;
            display: none;
            font-weight: 600;
        }
        .item-put-off:hover {
            filter: brightness(1.08);
            text-decoration: none;
            color: #955C4A;
        }
        .item-hero {
            position: relative;
        }
        .item-hero:hover .item-put-off {
            display: block;
        }
        .equip-grid {
            border-collapse: separate;
            border-spacing: 2px;
        }
        .profile-avatar-cell { padding: 4px 7px; vertical-align: middle; }
        .profile-avatar-frame {
            position: relative;
            box-sizing: border-box;
            width: 170px;
            height: 238px;
            margin: 0 auto;
            padding: 5px;
            border: 1px solid #d6b16d;
            background: linear-gradient(135deg, #eed59a 0%, #825526 18%, #3b2415 48%, #9c6a31 78%, #f0d18c 100%);
            box-shadow: 0 2px 7px rgba(45, 24, 10, .55), inset 0 0 0 1px #3b2415;
        }
        .profile-avatar-frame::before {
            position: absolute;
            z-index: 1;
            inset: 3px;
            border: 1px solid rgba(245, 220, 163, .72);
            content: '';
            pointer-events: none;
        }
        .profile-avatar-frame::after {
            position: absolute;
            right: 7px;
            bottom: 7px;
            left: 7px;
            height: 24px;
            background: linear-gradient(180deg, transparent, rgba(29, 17, 10, .82));
            content: '';
            pointer-events: none;
        }
        .profile-avatar-frame__image {
            display: block;
            width: 100%;
            height: 100%;
            background: #302216 url({{ asset('img/bg/bgg2.gif') }}) repeat;
            object-fit: cover;
            object-position: center 20%;
        }
        .artifact-grid {
            display: flex;
            flex-wrap: wrap;
            width: 100%;
            gap: 2px;
        }
        .artifact-grid .item-hero {
            width: 60px;
        }
    </style>

    {!! $itemTooltipScript !!}
    <script>
        window.gebi = window.gebi || function (id) { return document.getElementById(id); };

        function hideEquippedItemTooltip() {
            try {
                showItemInfo({ dataset: {} }, event, 0);
            } catch (e) {
                const tooltip = window.top?.document?.getElementById('artifact_alt')
                    || document.getElementById('artifact_alt');
                if (tooltip) {
                    tooltip.style.display = 'none';
                }
            }
        }
    </script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <script src="{{ asset('js/injury_timer.js') }}?v={{ filemtime(public_path('js/injury_timer.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/injury.css') }}?v={{ filemtime(public_path('css/injury.css')) }}">
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
</head>
<body class="regcolor">
<div id="artifact_alt" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 0; top: 0"></div>

<table cellspacing="0" cellpadding="10" width="100%" height="100%" id="item_list">
    <tbody>
    <tr valign="top">
        <td width="270px">
            <table class="equip-grid" cellspacing="0" cellpadding="0" border="0">
                <tbody>
                <tr>
                    @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->earring1Slot, 'emptyImage' => 'img/bg/slots/empty_slot_earring.webp'])
                    @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->necklace1Slot, 'emptyImage' => 'img/bg/slots/empty_slot_necklace.webp'])
                    <td class="item-hero" align="center"
                        @if(!$injuriesBySlot->has('helmet') && $playerEquip->helmet) data-id="{{ $playerEquip->helmetSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                        @if($injury = $injuriesBySlot->get('helmet'))
                            @include('backpack::partials.injury_slot', compact('injury'))
                        @elseif($playerEquip->helmet)
                            <img src="{{ $playerEquip->helmetSlot->itemInfo->image }}" class="hero-itm" id="i2n1" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerEquip->helmetSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        @else
                            <img src="{{ asset('img/bg/slots/empty_slot_helm.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_helm.webp')) }}" class="hero-itm" id="i4n1">
                        @endif
                    </td>
                    @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->necklace2Slot, 'emptyImage' => 'img/bg/slots/empty_slot_necklace.webp'])
                    @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->earring2Slot, 'emptyImage' => 'img/bg/slots/empty_slot_earring.webp'])
                </tr>
                <tr>
                    <td class="item-hero"
                        @if(!$injuriesBySlot->has('shoulder') && $playerEquip->shoulder) data-id="{{ $playerEquip->shoulderSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                        @if($injury = $injuriesBySlot->get('shoulder'))
                            @include('backpack::partials.injury_slot', compact('injury'))
                        @elseif($playerEquip->shoulder)
                            <img src="{{ $playerEquip->shoulderSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerEquip->shoulderSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        @else
                            <img src="{{ asset('img/bg/slots/empty_slot_shoulder.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_shoulder.webp')) }}" class="hero-itm" id="i4n1">
                        @endif
                    </td>
                    <td class="profile-avatar-cell" align="center" rowspan="4" colspan="3">
                        <div class="profile-avatar-frame">
                            <img class="profile-avatar-frame__image" src="{{ public_media_url(auth()->user()?->profile?->avatar, fallback: 'img/avatar/dark_elf.jpg') }}" alt="{{ auth()->user()?->name }}">
                        </div>
                    </td>
                    <td class="item-hero"
                        @if(!$injuriesBySlot->has('forearm') && $playerEquip->forearm) data-id="{{ $playerEquip->forearmSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                        @if($injury = $injuriesBySlot->get('forearm'))
                            @include('backpack::partials.injury_slot', compact('injury'))
                        @elseif($playerEquip->forearm)
                            <img src="{{ $playerEquip->forearmSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerEquip->forearmSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        @else
                            <img src="{{ asset('img/bg/slots/empty_slot_forearm.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_forearm.webp')) }}" class="hero-itm" id="i4n1">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="item-hero"
                        @if(!$injuriesBySlot->has('hand_left') && ($playerEquip->handLeft || $playerEquip->hand_left_mirror)) data-id="{{ ($playerEquip->handLeft ?? $playerEquip->hand_left_mirror)->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                        @if($injury = $injuriesBySlot->get('hand_left'))
                            @include('backpack::partials.injury_slot', compact('injury'))
                        @elseif($playerEquip->handLeft)
                            <img src="{{ $playerEquip->handLeft->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerEquip->handLeft->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        @elseif($playerEquip->hand_left_mirror)
                            {{-- Зеркало дворучного оружия из второй руки --}}
                            <img src="{{ $playerEquip->hand_left_mirror->itemInfo->image }}" class="hero-itm" style="opacity: .6; background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                        @else
                            <img src="{{ asset('img/bg/slots/empty_slot_hand_left.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_hand_left.webp')) }}" class="hero-itm" id="i4n1">
                        @endif
                    </td>
                    <td class="item-hero"
                        @if(!$injuriesBySlot->has('hand_right') && ($playerEquip->handRight || $playerEquip->hand_right_mirror)) data-id="{{ ($playerEquip->handRight ?? $playerEquip->hand_right_mirror)->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                        @if($injury = $injuriesBySlot->get('hand_right'))
                            @include('backpack::partials.injury_slot', compact('injury'))
                        @elseif($playerEquip->handRight)
                            <img src="{{ $playerEquip->handRight->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerEquip->handRight->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        @elseif($playerEquip->hand_right_mirror)
                            {{-- Зеркало дворучного оружия из первой руки --}}
                            <img src="{{ $playerEquip->hand_right_mirror->itemInfo->image }}" class="hero-itm" style="opacity: .6; background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                        @else
                            <img src="{{ asset('img/bg/slots/empty_slot_hand_right.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_hand_right.webp')) }}" class="hero-itm" id="i4n1">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="item-hero"
                        @if(!$injuriesBySlot->has('armor') && $playerEquip->armor) data-id="{{ $playerEquip->armorSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                        @if($injury = $injuriesBySlot->get('armor'))
                            @include('backpack::partials.injury_slot', compact('injury'))
                        @elseif($playerEquip->armor)
                            <img src="{{ $playerEquip->armorSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerEquip->armorSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        @else
                            <img src="{{ asset('img/bg/slots/empty_slot_armor.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_armor.webp')) }}" class="hero-itm" id="i4n1">
                        @endif
                    </td>
                    <td class="item-hero"
                        @if(!$injuriesBySlot->has('legging') && $playerEquip->legging) data-id="{{ $playerEquip->leggingSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                        @if($injury = $injuriesBySlot->get('legging'))
                            @include('backpack::partials.injury_slot', compact('injury'))
                        @elseif($playerEquip->legging)
                            <img src="{{ $playerEquip->leggingSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerEquip->leggingSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        @else
                            <img src="{{ asset('img/bg/slots/empty_slot_legging.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_legging.webp')) }}" class="hero-itm" id="i4n1">
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="item-hero"
                        @if(!$injuriesBySlot->has('chain_armor') && $playerEquip->chain_armor) data-id="{{ $playerEquip->chainArmorSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                        @if($injury = $injuriesBySlot->get('chain_armor'))
                            @include('backpack::partials.injury_slot', compact('injury'))
                        @elseif($playerEquip->chain_armor)
                            <img src="{{ $playerEquip->chainArmorSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerEquip->chainArmorSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        @else
                            <img src="{{ asset('img/bg/slots/empty_slot_chain_armor.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_chain_armor.webp')) }}" class="hero-itm" id="i4n1">
                        @endif
                    </td>
                    <td class="item-hero"
                        @if(!$injuriesBySlot->has('shoes') && $playerEquip->shoes) data-id="{{ $playerEquip->shoesSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                        @if($injury = $injuriesBySlot->get('shoes'))
                            @include('backpack::partials.injury_slot', compact('injury'))
                        @elseif($playerEquip->shoes)
                            <img src="{{ $playerEquip->shoesSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerEquip->shoesSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        @else
                            <img src="{{ asset('img/bg/slots/empty_slot_shoes.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_shoes.webp')) }}" class="hero-itm" id="i4n1">
                        @endif
                    </td>
                </tr>
                <tr>
                    {{-- Кольца --}}
                    @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->ring1Slot, 'emptyImage' => 'img/bg/slots/empty_slot_ring.webp'])
                    @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->ring2Slot, 'emptyImage' => 'img/bg/slots/empty_slot_ring.webp'])
                    @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->ring3Slot, 'emptyImage' => 'img/bg/slots/empty_slot_ring.webp'])
                    @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->ring4Slot, 'emptyImage' => 'img/bg/slots/empty_slot_ring.webp'])
                    @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->ring5Slot, 'emptyImage' => 'img/bg/slots/empty_slot_ring.webp'])
                </tr>
                <tr>
                    {{-- Пояса и сумки --}}
                    <td colspan="5" align="center" style="padding:0;">
                        <table class="equip-grid" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto;"><tr>

                            <td class="item-hero" align="center"
                                @if($playerEquip->belt_first) data-id="{{ $playerEquip->beltFirstSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                                @if($playerEquip->belt_first)
                                    <img src="{{ $playerEquip->beltFirstSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                                    <a href="{{ route('items.put_off', ['id' => $playerEquip->beltFirstSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                                @else
                                    <img src="{{ asset('img/bg/slots/empty_slot_belt.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_belt.webp')) }}" class="hero-itm">
                                @endif
                            </td>

                            <td class="item-hero" align="center"
                                @if($playerEquip->belt_second) data-id="{{ $playerEquip->beltSecondSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                                @if($playerEquip->belt_second)
                                    <img src="{{ $playerEquip->beltSecondSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                                    <a href="{{ route('items.put_off', ['id' => $playerEquip->beltSecondSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                                @else
                                    <img src="{{ asset('img/bg/slots/empty_slot_belt.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_belt.webp')) }}" class="hero-itm">
                                @endif
                            </td>

                            <td class="item-hero" align="center"
                                @if($playerEquip->bag_first) data-id="{{ $playerEquip->bagFirstSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                                @if($playerEquip->bag_first)
                                    <img src="{{ $playerEquip->bagFirstSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                                    <a href="{{ route('items.put_off', ['id' => $playerEquip->bagFirstSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                                @else
                                    <img src="{{ asset('img/bg/slots/empty_slot_bag.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_bag.webp')) }}" class="hero-itm">
                                @endif
                             </td>

                            <td class="item-hero" align="center"
                                @if($playerEquip->bag_second) data-id="{{ $playerEquip->bagSecondSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                                @if($playerEquip->bag_second)
                                    <img src="{{ $playerEquip->bagSecondSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                                    <a href="{{ route('items.put_off', ['id' => $playerEquip->bagSecondSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                                @else
                                    <img src="{{ asset('img/bg/slots/empty_slot_bag.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_bag.webp')) }}" class="hero-itm">
                                @endif
                            </td>
                        </tr></table>
                    </td>
                </tr>
                <tr>
                    {{-- Плащ и колчан --}}
                    <td colspan="5" align="center" style="padding:0;">
                        <table class="equip-grid" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto;"><tr>
                            <td class="item-hero"
                                @if($playerEquip->cloak) data-id="{{ $playerEquip->cloakSlot->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" @endif>
                                @if($playerEquip->cloak)
                                    <img src="{{ $playerEquip->cloakSlot->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                                    <a href="{{ route('items.put_off', ['id' => $playerEquip->cloakSlot->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                                @else
                                    <img src="{{ asset('img/bg/slots/empty_slot_cloak.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_cloak.webp')) }}" class="hero-itm" title="{{ __('Плащ') }}">
                                @endif
                            </td>
                            {{-- Колчан --}}
                            @include('backpack::partials.jewelry-slot', ['item' => $playerEquip->quiverSlot, 'emptyImage' => 'img/bg/slots/empty_slot_quiver.webp'])
                        </tr></table>
                    </td>
                </tr>
                </tbody>
            </table>

            @if($playerArtifacts->isNotEmpty())
                <div style="height:15px;font-size:1px;">&nbsp;</div>
                <table border="0" cellspacing="0" cellpadding="0" style="margin: 0 auto;">
                    <tbody>
                    <tr height="22">
                        <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                        <td align="center" class="tbl-usi-hdr mbg">{{ __("Артефакты") }}</td>
                        <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                    </tr>
                    </tbody>
                </table>
                <div class="artifact-grid">
                    @foreach($playerArtifacts as $playerArtifact)
                        <div class="item-hero" data-id="{{ $playerArtifact->item->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)">
                            <img src="{{ $playerArtifact->item->itemInfo->image }}" class="hero-itm" style="background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); border-color: rgb(206, 187, 170);">
                            <a href="{{ route('items.put_off', ['id' => $playerArtifact->item->id]) }}" class="item-put-off" onclick="hideEquippedItemTooltip(); GameActionRequest.submit(this.href); return false;">{{ __("снять") }}</a>
                        </div>
                    @endforeach
                </div>
                <div style="height:10px;font-size:1px;">&nbsp;</div>
            @endif
        </td>
    </tr>
    </tbody>
</table>

<script>
    {{-- Страница вложена в обёртку раздела «Вещи»: top — игровое окно, parent — обёртка --}}
    @if (session()->has('message'))
        try { window.top.showErrorIframe(@js(session('message'))) } catch(e) {}
    @endif
    @if (session()->has('hotbar_refresh'))
        try { window.top.refreshHotbar(); } catch(e) {}
    @endif
    @if (session()->has('equip_changed'))
        try { window.parent.reloadBag(); } catch(e) {}
        try { window.top.sendToFrame('character-frame', @json($hpMp)); } catch(e) {}
    @endif

</script>

</body>
</html>
