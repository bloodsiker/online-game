<html>
<head>
    <meta charset="UTF-8">
    @include('item::partials.socket-styles')
    @include('partials.google-tag')
    @include('partials.seo', [
        'title' => __(':name [:lvl] — персонаж игры :game', ['name' => $user->name, 'lvl' => $user->player->lvl, 'game' => __('homepage.game_name')]),
        'description' => __(':name — :race, :class, :lvl уровень. Профиль персонажа браузерной фэнтезийной MMORPG :game: экипировка, характеристики и статистика боёв.', ['name' => $user->name, 'race' => $user->player->race?->name ?? '—', 'class' => $stats->getDisplayCombatClassLabel(), 'lvl' => $user->player->lvl, 'game' => __('homepage.game_name')]),
        'type' => 'profile',
    ])
    <style>
        @include('user::partials.info-frame-styles')
        @include('item::partials.upgrade-slot-styles')
        @include('item::partials.upgrade-frame-styles')
        .hero-itm { display: block; padding: 0; width: 60px; height: 60px; border: 0; }
        .hero-itm.equipped { background: linear-gradient(0deg, rgb(206, 187, 170), rgb(233, 225, 217)); cursor: pointer; }
        td.item-hero { position: relative; line-height: 0; }
        .equip-grid { border-collapse: separate; border-spacing: 2px; }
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
        .profile-effects-icon {
            position: absolute;
            bottom: 8px;
            left: 50%;
            z-index: 3;
            display: block;
            width: 28px;
            height: 28px;
            line-height: 0;
            border: 1.5px solid #e3c06d;
            border-radius: 50%;
            background: radial-gradient(circle at 38% 32%, #a9ec6c 0%, #4c9a28 55%, #1f5212 100%);
            box-shadow: 0 1px 4px rgba(0, 0, 0, .65), inset 0 0 0 1px rgba(255, 255, 255, .2);
            transform: translateX(-50%);
            transition: transform .15s ease, filter .15s ease;
        }
        .profile-effects-icon:hover { transform: translateX(-50%) scale(1.1); filter: brightness(1.12); text-decoration: none; }
        .profile-effects-icon img { position: absolute; top: 2px; left: 3px; display: block; width: 22px; height: 22px; filter: drop-shadow(0 1px 1px rgba(0, 0, 0, .6)); }
        .medal_bg td { text-align: center; vertical-align: middle; background-repeat: no-repeat; height: 53px; }
        .medal_bg_c { background: url({{ asset('img/medal/medal_c.gif') }}) top center; width: 45px; }
        .medal_bg_c img { width: 35px; height: 35px; border: 0; vertical-align: middle; }
        .medal_bg img { cursor: pointer; }
        #artifact_alt .aa-table {
            border-radius: 30px 30px 0 0;
            box-shadow: 3px 3px 3px -1px rgba(0, 0, 0, 0.2);
            font-size: 11px;
        }
        .aa-tl {
            background: url(/img/bg/item_info/tbl-pop_corner-top-left.gif) no-repeat;
            width: 14px;
            height: 24px;
        }
        .aa-t {
            background: url(/img/bg/item_info/tbl-pop_top.gif);
            height: 24px;
        }
        .aa-tr {
            background: url(/img/bg/item_info/tbl-pop_corner-top-right.gif) no-repeat;
            width: 14px;
            height: 24px;
        }
        .aa-l {
            background: url(/img/bg/item_info/tbl-pop_left.gif) repeat-y;
            width: 14px;
        }
        .aa-r {
            background: url(/img/bg/item_info/tbl-pop_right.gif) repeat-y;
            width: 14px;
        }
        .aa-bl {
            background: url(/img/bg/item_info/tbl-pop_corner-bottom-left.gif) no-repeat;
            width: 14px;
            height: 5px;
        }
        .aa-b {
            background: url(/img/bg/item_info/tbl-pop_bottom.gif) repeat-x;
            height: 5px;
        }
        .aa-br {
            background: url(/img/bg/item_info/tbl-pop_corner-bottom-right.gif) no-repeat;
            width: 14px;
            height: 5px;
        }
        .list_dark { background-color: #F4BB8A; }
        .skill_list td { padding: 0 7px; }
        .red, .red * { color: #d00000; }
        /* ББ-коды анкеты (ProfileMarkupRenderer) */
        .profile-markup .profile-markup-list { margin: 2px 0; padding-left: 18px; }
        .profile-markup .profile-markup-item { font-weight: bold; text-decoration: none; }
        .profile-markup .profile-markup-item:hover { text-decoration: underline; }
    </style>
    {!! $itemTooltipScript !!}
    <script>
        window.gebi = window.gebi || function (id) { return document.getElementById(id); };
    </script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <script src="{{ asset('js/injury_timer.js') }}?v={{ filemtime(public_path('js/injury_timer.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/injury.css') }}?v={{ filemtime(public_path('css/injury.css')) }}">
</head>
<body class="bg2 regcolor" topmargin="0" leftmargin="0">
<div id="artifact_alt" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 0;top: 0"></div>
<table width="100%" height="100%" cellpadding="0" cellspacing="0" border="0">
    <tbody>
    <tr>
        <td align="center" valign="middle">
            <table height="10%" width="860" border="0" cellspacing="0" cellpadding="0" align="center">
                <tbody>
                @include('partials.info-logo')
                <tr>
                    <td>
                        <div class="common-block">
                            <div class="corner-tl"></div>
                            <div class="corner-tr"></div>
                            <div class="corner-bl"></div>
                            <div class="corner-br"></div>
                            <div class="bg-t">
                                <div class="common-header">
                                    <div class="h-inner">
                                        <div class="h-txt">{{ $user->name }} [{{ $user->player->lvl }}]</div>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-l"><div class="bg-r"><div class="bg-inner"><div class="bg-inner-l"><div class="bg-inner-r"><div class="bg-inner-t"><div class="bg-inner-b">
                            <div class="common-content">

                                <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                    <tbody>
                                    <tr>
                                        {{-- Левая колонка: медали + кукла с экипировкой --}}
                                        <td valign="top" width="320">

                                            {{-- Полученные медали за репутацию --}}
                                            <table border="0" cellpadding="0" cellspacing="0" align="center" class="medal_bg">
                                                <tbody>
                                                <tr>
                                                    <td><img id="medal_l" src="{{ asset('img/medal/medal_l.gif') }}" border="0" width="25" height="52" onclick="moveMedals(-1);"></td>
                                                    <td class="medal_bg_c" id="medal_0"></td>
                                                    <td class="medal_bg_c" id="medal_1"></td>
                                                    <td class="medal_bg_c" id="medal_2"></td>
                                                    <td class="medal_bg_c" id="medal_3"></td>
                                                    <td class="medal_bg_c" id="medal_4"></td>
                                                    <td class="medal_bg_c" id="medal_5"></td>
                                                    <td><img id="medal_r" src="{{ asset('img/medal/medal_r.gif') }}" border="0" width="25" height="52" onclick="moveMedals(1);"></td>
                                                </tr>
                                                </tbody>
                                            </table>
                                            <div style="margin-top:4px; color:#5d3b28; font-size:11px; text-align:center;">
                                                <img src="{{ asset('main/images/data/rating/rat_rep.png') }}" width="20" height="16" alt="" style="vertical-align:middle;">
                                                Репутационный рейтинг:
                                                <b class="redd">{{ number_format($user->player->reputation_rating, 0, '.', ' ') }}</b>
                                            </div>
                                            <div style="height:6px;font-size:1px;">&nbsp;</div>

                                            @php
                                                $equip = $user->player->playerEquip;
                                                $enhancementsFor = static fn ($item) => [
                                                    'sockets' => $itemTooltips[$item?->id]['socketIndicators'] ?? [],
                                                    'runes' => $itemTooltips[$item?->id]['runeIndicators'] ?? [],
                                                ];
                                                $emptySlotImage = asset('img/bg/empty_slot.gif');
                                                $slotAttrs = static function ($item): string {
                                                    if ($item === null) {
                                                        return 'class="item-hero"';
                                                    }

                                                    $frame = \App\Modules\Item\Presentation\Services\ItemUpgradeFrame::forLevel((int) $item->upgrade_lvl);
                                                    $frameAttr = $frame === null ? '' : ' data-upgrade-frame="'.$frame.'"';

                                                    return 'class="item-hero item-upgrade-slot"'.$frameAttr.' data-id="'.(int) $item->id.'" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)" onclick="window.open(\''.route('items.info', ['id' => $item->id]).'\', \'\', \'width=730,height=550,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no\'); return false;"';
                                                };
                                                // $placeholder — плейсхолдер пустой ячейки (public/img/bg/slots/empty_slot_{name}.webp).
                                                $slotImage = static fn ($item, ?string $placeholder = null): string => $item === null
                                                    ? ($placeholder !== null ? asset('img/bg/slots/empty_slot_'.$placeholder.'.webp').'?v='.@filemtime(public_path('img/bg/slots/empty_slot_'.$placeholder.'.webp')) : $emptySlotImage)
                                                    : $item->itemInfo->image;
                                            @endphp
                                            <table class="equip-grid" cellspacing="0" cellpadding="0" border="0" align="center">
                                                <tbody>
                                                <tr>
                                                    <td {!! $slotAttrs($equip?->earring1Slot) !!} align="center"><img src="{{ $slotImage($equip?->earring1Slot, 'earring') }}" class="hero-itm @if($equip?->earring1Slot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->earring1Slot))</td>
                                                    <td {!! $slotAttrs($equip?->necklace1Slot) !!} align="center"><img src="{{ $slotImage($equip?->necklace1Slot, 'necklace') }}" class="hero-itm @if($equip?->necklace1Slot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->necklace1Slot))</td>
                                                    <td {!! $slotAttrs($injuriesBySlot->has('helmet') ? null : $equip?->helmetSlot) !!} align="center">
                                                        @if($injury = $injuriesBySlot->get('helmet'))
                                                            @include('backpack::partials.injury_slot', compact('injury'))
                                                        @else
                                                            <img src="{{ $slotImage($equip?->helmetSlot, 'helm') }}" class="hero-itm @if($equip?->helmetSlot) equipped @endif" id="i2n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->helmetSlot))
                                                        @endif
                                                    </td>
                                                    <td {!! $slotAttrs($equip?->necklace2Slot) !!} align="center"><img src="{{ $slotImage($equip?->necklace2Slot, 'necklace') }}" class="hero-itm @if($equip?->necklace2Slot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->necklace2Slot))</td>
                                                    <td {!! $slotAttrs($equip?->earring2Slot) !!} align="center"><img src="{{ $slotImage($equip?->earring2Slot, 'earring') }}" class="hero-itm @if($equip?->earring2Slot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->earring2Slot))</td>
                                                </tr>
                                                <tr>
                                                    <td {!! $slotAttrs($injuriesBySlot->has('shoulder') ? null : $equip?->shoulderSlot) !!}>
                                                        @if($injury = $injuriesBySlot->get('shoulder'))
                                                            @include('backpack::partials.injury_slot', compact('injury'))
                                                        @else
                                                            <img src="{{ $slotImage($equip?->shoulderSlot, 'shoulder') }}" class="hero-itm @if($equip?->shoulderSlot) equipped @endif" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->shoulderSlot))
                                                        @endif
                                                    </td>
                                                    <td class="profile-avatar-cell" align="center" rowspan="4" colspan="3">
                                                        <div class="profile-avatar-frame">
                                                            <img class="profile-avatar-frame__image" src="{{ public_media_url($user->profile?->avatar, fallback: 'img/avatar/dark_elf.jpg') }}" alt="{{ $user->name }}">
                                                            @if(count($activeEffects) > 0)
                                                                @php $hasCurse = collect($activeEffects)->contains('isCurse', true); @endphp
                                                                <a class="profile-effects-icon @if($hasCurse) has-curse @endif"
                                                                   href="{{ route('info.user.effects', $user->id) }}"
                                                                   target="_blank"
                                                                   data-id="effects_{{ $user->id }}"
                                                                   aria-label="{{ __('Временные эффекты') }}"
                                                                   onmouseover="showItemInfo(this,event,2)"
                                                                   onmouseout="showItemInfo(this,event,0)"
                                                                   onclick="window.open(this.href, 'effects_{{ $user->id }}', 'width=780,height=760,scrollbars=yes,resizable=yes'); return false;">
                                                                    <img src="{{ asset('img/icon/effects-fist.webp') }}?v={{ filemtime(public_path('img/icon/effects-fist.webp')) }}" width="22" height="22" alt="">
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td {!! $slotAttrs($injuriesBySlot->has('forearm') ? null : $equip?->forearmSlot) !!}>
                                                        @if($injury = $injuriesBySlot->get('forearm'))
                                                            @include('backpack::partials.injury_slot', compact('injury'))
                                                        @else
                                                            <img src="{{ $slotImage($equip?->forearmSlot, 'forearm') }}" class="hero-itm @if($equip?->forearmSlot) equipped @endif" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->forearmSlot))
                                                        @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td {!! $slotAttrs($injuriesBySlot->has('hand_left') ? null : ($equip?->handLeft ?? $equip?->hand_left_mirror)) !!}>
                                                        @if($injury = $injuriesBySlot->get('hand_left'))
                                                            @include('backpack::partials.injury_slot', compact('injury'))
                                                        @else
                                                            @if(! $equip?->handLeft && $equip?->hand_left_mirror)
                                                                {{-- Дворучное оружие из другой руки — полупрозрачно, как на манекене в рюкзаке --}}
                                                                <img src="{{ $equip->hand_left_mirror->itemInfo->image }}" class="hero-itm equipped" style="opacity: .6;" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip->hand_left_mirror))
                                                            @else
                                                                <img src="{{ $slotImage($equip?->handLeft, 'hand_left') }}" class="hero-itm @if($equip?->handLeft) equipped @endif" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->handLeft))
                                                            @endif
                                                        @endif
                                                    </td>
                                                    <td {!! $slotAttrs($injuriesBySlot->has('hand_right') ? null : ($equip?->handRight ?? $equip?->hand_right_mirror)) !!}>
                                                        @if($injury = $injuriesBySlot->get('hand_right'))
                                                            @include('backpack::partials.injury_slot', compact('injury'))
                                                        @else
                                                            @if(! $equip?->handRight && $equip?->hand_right_mirror)
                                                                {{-- Дворучное оружие из другой руки — полупрозрачно, как на манекене в рюкзаке --}}
                                                                <img src="{{ $equip->hand_right_mirror->itemInfo->image }}" class="hero-itm equipped" style="opacity: .6;" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip->hand_right_mirror))
                                                            @else
                                                                <img src="{{ $slotImage($equip?->handRight, 'hand_right') }}" class="hero-itm @if($equip?->handRight) equipped @endif" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->handRight))
                                                            @endif
                                                        @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td {!! $slotAttrs($injuriesBySlot->has('armor') ? null : $equip?->armorSlot) !!}>
                                                        @if($injury = $injuriesBySlot->get('armor'))
                                                            @include('backpack::partials.injury_slot', compact('injury'))
                                                        @else
                                                            <img src="{{ $slotImage($equip?->armorSlot, 'armor') }}" class="hero-itm @if($equip?->armorSlot) equipped @endif" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->armorSlot))
                                                        @endif
                                                    </td>
                                                    <td {!! $slotAttrs($injuriesBySlot->has('legging') ? null : $equip?->leggingSlot) !!}>
                                                        @if($injury = $injuriesBySlot->get('legging'))
                                                            @include('backpack::partials.injury_slot', compact('injury'))
                                                        @else
                                                            <img src="{{ $slotImage($equip?->leggingSlot, 'legging') }}" class="hero-itm @if($equip?->leggingSlot) equipped @endif" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->leggingSlot))
                                                        @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td {!! $slotAttrs($injuriesBySlot->has('chain_armor') ? null : $equip?->chainArmorSlot) !!}>
                                                        @if($injury = $injuriesBySlot->get('chain_armor'))
                                                            @include('backpack::partials.injury_slot', compact('injury'))
                                                        @else
                                                            <img src="{{ $slotImage($equip?->chainArmorSlot, 'chain_armor') }}" class="hero-itm @if($equip?->chainArmorSlot) equipped @endif" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->chainArmorSlot))
                                                        @endif
                                                    </td>
                                                    <td {!! $slotAttrs($injuriesBySlot->has('shoes') ? null : $equip?->shoesSlot) !!}>
                                                        @if($injury = $injuriesBySlot->get('shoes'))
                                                            @include('backpack::partials.injury_slot', compact('injury'))
                                                        @else
                                                            <img src="{{ $slotImage($equip?->shoesSlot, 'shoes') }}" class="hero-itm @if($equip?->shoesSlot) equipped @endif" id="i4n1"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->shoesSlot))
                                                        @endif
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                            <table class="equip-grid" cellspacing="0" cellpadding="0" border="0" align="center">
                                                <tbody>
                                                <tr>
                                                    {{-- Кольца --}}
                                                    <td {!! $slotAttrs($equip?->ring1Slot) !!} align="center"><img src="{{ $slotImage($equip?->ring1Slot, 'ring') }}" class="hero-itm @if($equip?->ring1Slot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->ring1Slot))</td>
                                                    <td {!! $slotAttrs($equip?->ring2Slot) !!} align="center"><img src="{{ $slotImage($equip?->ring2Slot, 'ring') }}" class="hero-itm @if($equip?->ring2Slot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->ring2Slot))</td>
                                                    <td {!! $slotAttrs($equip?->ring3Slot) !!} align="center"><img src="{{ $slotImage($equip?->ring3Slot, 'ring') }}" class="hero-itm @if($equip?->ring3Slot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->ring3Slot))</td>
                                                    <td {!! $slotAttrs($equip?->ring4Slot) !!} align="center"><img src="{{ $slotImage($equip?->ring4Slot, 'ring') }}" class="hero-itm @if($equip?->ring4Slot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->ring4Slot))</td>
                                                    <td {!! $slotAttrs($equip?->ring5Slot) !!} align="center"><img src="{{ $slotImage($equip?->ring5Slot, 'ring') }}" class="hero-itm @if($equip?->ring5Slot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->ring5Slot))</td>
                                                </tr>
                                                </tbody>
                                            </table>
                                            <table class="equip-grid" cellspacing="0" cellpadding="0" border="0" align="center">
                                                <tbody>
                                                <tr>
                                                    <td {!! $slotAttrs($equip?->beltFirstSlot) !!} align="center">
                                                        <img src="{{ $slotImage($equip?->beltFirstSlot, 'belt') }}" class="hero-itm @if($equip?->beltFirstSlot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->beltFirstSlot))
                                                    </td>
                                                    <td {!! $slotAttrs($equip?->beltSecondSlot) !!} align="center">
                                                        <img src="{{ $slotImage($equip?->beltSecondSlot, 'belt') }}" class="hero-itm @if($equip?->beltSecondSlot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->beltSecondSlot))
                                                    </td>
                                                    <td {!! $slotAttrs($equip?->bagFirstSlot) !!} align="center">
                                                        <img src="{{ $slotImage($equip?->bagFirstSlot, 'bag') }}" class="hero-itm @if($equip?->bagFirstSlot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->bagFirstSlot))
                                                    </td>
                                                    <td {!! $slotAttrs($equip?->bagSecondSlot) !!} align="center">
                                                        <img src="{{ $slotImage($equip?->bagSecondSlot, 'bag') }}" class="hero-itm @if($equip?->bagSecondSlot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->bagSecondSlot))
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                            <table class="equip-grid" cellspacing="0" cellpadding="0" border="0" align="center">
                                                <tbody>
                                                <tr>
                                                    <td {!! $slotAttrs($equip?->cloakSlot) !!} align="center"><img src="{{ $slotImage($equip?->cloakSlot, 'cloak') }}" class="hero-itm @if($equip?->cloakSlot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->cloakSlot))</td>
                                                    <td {!! $slotAttrs($equip?->quiverSlot) !!} align="center"><img src="{{ $slotImage($equip?->quiverSlot, 'quiver') }}" class="hero-itm @if($equip?->quiverSlot) equipped @endif"> @include('item::partials.socket-indicators', $enhancementsFor($equip?->quiverSlot))</td>
                                                </tr>
                                                </tbody>
                                            </table>

                                            @if($locationPath !== '')
                                            <div style="height:10px;font-size:1px;">&nbsp;</div>

                                            {{-- Текущая локация персонажа --}}
                                            <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                                <tbody>
                                                <tr height="22">
                                                    <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
                                                    <td class="tbl-shp-sml tt" valign="top" align="center">
                                                        <table border="0" cellspacing="0" cellpadding="0">
                                                            <tbody>
                                                            <tr height="22">
                                                                <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                                                                <td align="center" class="tbl-usi-hdr mbg">{{ $user->currentLocation?->name }}</td>
                                                                <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                                                            </tr>
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                    <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
                                                </tr>
                                                <tr>
                                                    <td class="tbl-shp-sides ls">&nbsp;</td>
                                                    <td class="tbl-usi_bg" valign="top" align="center" style="padding:6px 4px;">
                                                        @include('user::partials.location-card', ['location' => $user->currentLocation])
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
                                            @endif
                                        </td>

                                        <td width="16">&nbsp;</td>

                                        {{-- Правая колонка: игровая информация --}}
                                        <td valign="top">
                                            <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                                <tbody>
                                                <tr height="22">
                                                    <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
                                                    <td class="tbl-shp-sml tt" valign="top" align="center">
                                                        <table border="0" cellspacing="0" cellpadding="0">
                                                            <tbody>
                                                            <tr height="22">
                                                                <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                                                                <td align="center" class="tbl-usi-hdr mbg">Игровая информация</td>
                                                                <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                                                            </tr>
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                    <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
                                                </tr>

                                                <tr>
                                                    <td class="tbl-shp-sides ls">&nbsp;</td>
                                                    <td class="tbl-usi_bg" valign="top" align="center" style="padding:6px 4px;">
                                                        <table class="coll w100 p10h p2v brd2-all" border="0">
                                                            <tbody>
                                                            @if($user->player->race)
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Раса</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $user->player->race->name }}</td>
                                                            </tr>
                                                            @endif
                                                            <tr>
                                                                <td class="brd2-top brd2-bt b">Класс персонажа</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getDisplayCombatClassLabel() }}</td>
                                                            </tr>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Побед</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $user->player->victory }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="brd2-top brd2-bt b">Поражений</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $user->player->death }}</td>
                                                            </tr>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Онлайн:</td>
                                                                <td class="brd2-top brd2-bt b" align="right">
                                                                    @if($isOnline)
                                                                        <span class="online-status">В игре</span>
                                                                    @else
                                                                        {{ $user->last_online_at ? \Carbon\Carbon::parse($user->last_online_at)->format('d.m.Y H:i') : '—' }}
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                            </tbody>
                                                        </table>

                                                        <div style="height:10px;font-size:1px;">&nbsp;</div>

                                                        <table class="coll w100 p10h p2v brd2-all">
                                                            <tbody>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Сила</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getStrength() }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="brd2-top brd2-bt b">Ловкость</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getAgility() }}</td>
                                                            </tr>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Интуиция</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getInt() }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="brd2-top brd2-bt b">Выносливость</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getEndurance() }}</td>
                                                            </tr>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Мудрость</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getMud() }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="brd2-top brd2-bt b">Интеллект</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getIntelligence() }}</td>
                                                            </tr>
                                                            </tbody>
                                                        </table>

                                                        <div style="height:10px;font-size:1px;">&nbsp;</div>

                                                        <table class="coll w100 p10h p2v brd2-all">
                                                            <tbody>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Здоровье</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $user->player->hp_now }} / {{ $stats->getHpMax() }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="brd2-top brd2-bt b">Мана</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $user->player->mp_now }} / {{ $stats->getMpMax() }}</td>
                                                            </tr>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Броня</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getArmor() }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="brd2-top brd2-bt b">Критический удар</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getCritical() }}</td>
                                                            </tr>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Уворот</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getDodge() }}</td>
                                                            </tr>
                                                            </tbody>
                                                        </table>

                                                        <div style="height:10px;font-size:1px;">&nbsp;</div>

                                                        <table class="coll w100 p10h p2v brd2-all">
                                                            <tbody>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Магическая атака</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getMagicAttack() }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="brd2-top brd2-bt b">Магическое сопротивление</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getMagicResistance() }}</td>
                                                            </tr>
                                                            <tr class="bg_l">
                                                                <td class="brd2-top brd2-bt b">Маг. критический удар</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getMagicCriticalChance() }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td class="brd2-top brd2-bt b">Маг. критический урон</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $stats->getMagicCritDamage() }}</td>
                                                            </tr>
                                                            @if($stats instanceof \App\Modules\Battle\Domain\Contracts\ElementalCombatant)
                                                                @if($stats->elementAttack())
                                                                <tr class="bg_l">
                                                                    <td class="brd2-top brd2-bt b">{{ __('Стихия атаки') }}</td>
                                                                    <td class="brd2-top brd2-bt b" align="right" style="color: {{ $stats->elementAttack()->color() }}">{{ $stats->elementAttack()->label() }} {{ $stats->elementPower() }}</td>
                                                                </tr>
                                                                @endif
                                                                @foreach(\App\Modules\Share\Domain\Enums\Element::cases() as $element)
                                                                    @if($stats->elementResist($element) > 0)
                                                                    <tr>
                                                                        <td class="brd2-top brd2-bt b">{{ __('Защита от стихии') }}</td>
                                                                        <td class="brd2-top brd2-bt b" align="right" style="color: {{ $element->color() }}">{{ $element->label() }} {{ $stats->elementResist($element) }}</td>
                                                                    </tr>
                                                                    @endif
                                                                @endforeach
                                                            @endif
                                                            </tbody>
                                                        </table>

                                                        @if($user->clanMembership)
                                                            <div style="height:10px;font-size:1px;">&nbsp;</div>
                                                            <table class="coll w100 p10h p2v brd2-all">
                                                                <tbody>
                                                                <tr class="bg_l">
                                                                    <td class="brd2-top brd2-bt b">Клан</td>
                                                                    <td class="brd2-top brd2-bt b redd" align="right">
                                                                        <a href="{{ route('clan.public', ['clan' => $user->clanMembership->clan->id]) }}" title="Открыть информацию о клане" onclick="window.open(this.href, '', 'width=730,height=700,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no'); return false;">{{ $user->clanMembership->clan->name }}@if($user->clanMembership->clan->icon)&nbsp;<img src="{{ Storage::disk('public')->url($user->clanMembership->clan->icon) }}" alt="" border="0" width="13" height="13" align="absmiddle">@endif</a>
                                                                    </td>
                                                                </tr>
                                                                @if($user->clanMembership->role)
                                                                <tr>
                                                                    <td class="brd2-top brd2-bt b">Звание</td>
                                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $user->clanMembership->role->name }}</td>
                                                                </tr>
                                                                @endif
                                                                </tbody>
                                                            </table>
                                                        @endif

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

                                            @if($user->player->skills->isNotEmpty())
                                            <div style="height:10px;font-size:1px;">&nbsp;</div>

                                            {{-- Навыки/Умения --}}
                                            <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                                <tbody>
                                                <tr height="22">
                                                    <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
                                                    <td class="tbl-shp-sml tt" valign="top" align="center">
                                                        <table border="0" cellspacing="0" cellpadding="0">
                                                            <tbody>
                                                            <tr height="22">
                                                                <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                                                                <td align="center" class="tbl-usi-hdr mbg">Навыки/Умения</td>
                                                                <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                                                            </tr>
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                    <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
                                                </tr>
                                                <tr>
                                                    <td class="tbl-shp-sides ls">&nbsp;</td>
                                                    <td class="tbl-usi_bg" valign="top" align="center" style="padding:6px 4px;">
                                                        <table class="coll w100 p10h p2v brd2-all">
                                                            <tbody>
                                                            @foreach($user->player->skills as $i => $playerSkill)
                                                            <tr class="{{ $i % 2 === 0 ? 'bg_l' : '' }}">
                                                                <td class="brd2-top brd2-bt b">{{ $playerSkill->skill->name }}</td>
                                                                <td class="brd2-top brd2-bt b redd" align="right">{{ $playerSkill->lvl }}</td>
                                                            </tr>
                                                            @endforeach
                                                            </tbody>
                                                        </table>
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
                                            @endif
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>

                                @php
                                    $equippedArtifacts = $playerArtifacts->filter(fn ($playerArtifact) => $playerArtifact->item !== null);
                                @endphp
                                @if($equippedArtifacts->isNotEmpty())
                                <div style="height:10px;font-size:1px;">&nbsp;</div>

                                {{-- Надетые артефакты --}}
                                <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                    <tbody>
                                    <tr height="22">
                                        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
                                        <td class="tbl-shp-sml tt" valign="top" align="center">
                                            <table border="0" cellspacing="0" cellpadding="0">
                                                <tbody>
                                                <tr height="22">
                                                    <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                                                    <td align="center" class="tbl-usi-hdr mbg">Артефакты</td>
                                                    <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                                                </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
                                    </tr>
                                    <tr>
                                        <td class="tbl-shp-sides ls">&nbsp;</td>
                                        <td class="tbl-usi_bg" valign="top" align="left" style="padding:3px 0 8px 0;">
                                            @foreach($equippedArtifacts as $playerArtifact)
                                                @php($upgradeFrame = \App\Modules\Item\Presentation\Services\ItemUpgradeFrame::forLevel((int) $playerArtifact->item->upgrade_lvl))
                                                <a class="profile-artifact item-upgrade-frame" href="{{ route('items.info', ['id' => $playerArtifact->item->id]) }}"
                                                   @if($upgradeFrame) data-upgrade-frame="{{ $upgradeFrame }}" @endif
                                                   data-id="{{ $playerArtifact->item->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)"
                                                   onclick="window.open(this.href, '', 'width=730,height=550,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no'); return false;">
                                                    <img src="{{ $playerArtifact->item->itemInfo->image }}" width="60" height="60" alt="{{ $playerArtifact->item->itemInfo->name }}"> @include('item::partials.socket-indicators', $enhancementsFor($playerArtifact->item))
                                                </a>
                                            @endforeach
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

                                <div style="height:10px;font-size:1px;">&nbsp;</div>
                                @endif

                                @php($equippedSouvenirs = $playerSouvenirs->filter(fn ($playerSouvenir) => $playerSouvenir->item !== null))
                                @if($equippedSouvenirs->isNotEmpty())
                                <div style="height:10px;font-size:1px;">&nbsp;</div>

                                {{-- Надетые сувениры --}}
                                <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                    <tbody>
                                    <tr height="22">
                                        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
                                        <td class="tbl-shp-sml tt" valign="top" align="center">
                                            <table border="0" cellspacing="0" cellpadding="0">
                                                <tbody>
                                                <tr height="22">
                                                    <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                                                    <td align="center" class="tbl-usi-hdr mbg">{{ __('Сувениры') }}</td>
                                                    <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                                                </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
                                    </tr>
                                    <tr>
                                        <td class="tbl-shp-sides ls">&nbsp;</td>
                                        <td class="tbl-usi_bg" valign="top" align="left" style="padding:3px 0 8px 0;">
                                            @foreach($equippedSouvenirs as $playerSouvenir)
                                                <a class="profile-artifact" href="{{ route('items.info', ['id' => $playerSouvenir->item->id]) }}"
                                                   data-id="{{ $playerSouvenir->item->id }}" onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)"
                                                   onclick="window.open(this.href, '', 'width=730,height=550,location=yes,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no'); return false;">
                                                    <img src="{{ $playerSouvenir->item->itemInfo->image }}" width="60" height="60" alt="{{ $playerSouvenir->item->itemInfo->name }}"> @include('item::partials.socket-indicators', $enhancementsFor($playerSouvenir->item))
                                                </a>
                                            @endforeach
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

                                <div style="height:10px;font-size:1px;">&nbsp;</div>
                                @endif

                                {{-- Полученные подарки --}}
                                @include('gift::profile-block', ['giftsBlock' => $giftsBlock ?? null])
                                @if(($giftsBlock ?? null)?->total)
                                <div style="height:10px;font-size:1px;">&nbsp;</div>
                                @endif

                                {{-- Личная информация --}}
                                <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                    <tbody>
                                    <tr height="22">
                                        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
                                        <td class="tbl-shp-sml tt" valign="top" align="center">
                                            <table border="0" cellspacing="0" cellpadding="0">
                                                <tbody>
                                                <tr height="22">
                                                    <td width="27" class="tbl-usi-hdr lc"><b></b></td>
                                                    <td align="center" class="tbl-usi-hdr mbg">Личная информация</td>
                                                    <td width="27" class="tbl-usi-hdr rc"><b></b></td>
                                                </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
                                    </tr>
                                    <tr id="personal_info">
                                        <td class="tbl-shp-sides ls">&nbsp;</td>
                                        <td class="tbl-usi_bg" valign="top" align="center" style="padding:6px 4px;">
                                            <table class="coll w100 p10h p2v brd2-all">
                                                <colgroup>
                                                    <col width="1%">
                                                    <col>
                                                </colgroup>
                                                <tbody>
                                                @include('user::partials.personal-info', ['profile' => $user->profile, 'nickname' => $user->name, 'age' => $age])
                                                </tbody>
                                            </table>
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

                            </div>
                            </div></div></div></div></div></div></div>
                            <div class="bg-b"></div>
                        </div>
                    </td>
                </tr>
                </tbody>
            </table>
        </td>
    </tr>
    </tbody>
</table>

<script>
    var MedalsOnPage = 6;
    var position = 0;
    var medals = @json($reputationMedals);

    function medalTooltipEscape(value) {
        var element = document.createElement('div');
        element.textContent = value == null ? '' : String(value);

        return element.innerHTML;
    }

    function renderMedalTooltip(medal) {
        var rows = '';
        var influenceMedal = medal.type === 'Медаль влияния';
        rows += '<tr class="skill_list list_dark"><td>' + (influenceMedal ? 'Территория' : 'Репутация') + '</td><td class="b red" align="right">' + medalTooltipEscape(medal.reputation) + '</td></tr>';
        rows += '<tr class="skill_list"><td>Получена за</td><td class="b red" align="right">' + Number(medal.minPoints).toLocaleString('ru-RU') + (influenceMedal ? ' влияния' : ' репутации') + '</td></tr>';

        if (Number(medal.rating) > 0) {
            rows += '<tr class="skill_list list_dark"><td>Рейтинг</td><td class="b red" align="right">+' + Number(medal.rating).toLocaleString('ru-RU') + '</td></tr>';
        }
        if (medal.earnedAt) {
            rows += '<tr class="skill_list"><td>Дата получения</td><td class="b red" align="right">' + medalTooltipEscape(medal.earnedAt) + '</td></tr>';
        }
        if (medal.description) {
            rows += '<tr class="skill_list list_dark"><td colspan="2" style="padding-top:4px;padding-bottom:4px">' + medalTooltipEscape(medal.description) + '</td></tr>';
        }
        if (Array.isArray(medal.stats) && medal.stats.length) {
            rows += '<tr class="skill_list"><td colspan="2"><b>Характеристики:</b><br>' + medal.stats.map(medalTooltipEscape).join('<br>') + '</td></tr>';
        }

        return '<table width="300" border="0" cellspacing="0" cellpadding="0" style="background-color:#FBD4A4" class="aa-table">'
            + '<tr><td width="14" class="aa-tl"><img src="/img/icon/d.gif" width="14" height="24"><br></td>'
            + '<td class="aa-t aa-table-t" align="center" style="vertical-align:middle"><b class="red">' + medalTooltipEscape(medal.name) + '</b></td>'
            + '<td width="14" class="aa-tr"><img src="/img/icon/d.gif" width="14" height="24"><br></td></tr>'
            + '<tr><td class="aa-l" style="padding:0"></td><td style="padding:0">'
            + '<table width="275" style="margin:3px" border="0" cellspacing="0" cellpadding="0" class="aa-table-t"><tr>'
            + '<td align="center" valign="middle" width="72" height="71" style="background:url(/main/images/user-reward-frame.png) center/72px 71px no-repeat">'
            + '<img src="' + medalTooltipEscape(medal.image) + '" alt="" width="60" height="60" border="0"></td>'
            + '<td valign="middle"><div><img src="/img/icon/tbl-shp_item-icon.gif" width="11" height="10" align="absmiddle">&nbsp;'
            + medalTooltipEscape(medal.type) + '</div></td></tr></table>'
            + '<table class="aa-table-t" width="100%" cellpadding="0" cellspacing="0" border="0">' + rows + '</table>'
            + '</td><td class="aa-r" style="padding:0"></td></tr>'
            + '<tr><td class="aa-bl"></td><td class="aa-b"></td><td class="aa-br"></td></tr></table>';
    }

    function showMedalInfo(image, event, show) {
        var tooltip = document.getElementById('artifact_alt');
        if (!tooltip) return;

        if (!show) {
            tooltip.style.display = 'none';
            document.onmousemove = function () {};
            return;
        }

        var medal = medals[Number(image.dataset.medalIndex)];
        if (!medal) return;

        if (show === 2) {
            tooltip.innerHTML = renderMedalTooltip(medal);
            tooltip.style.display = 'block';
            document.onmousemove = function (moveEvent) {
                showMedalInfo(image, moveEvent, 1);
            };
        }

        var spacing = 10;
        var x = event.clientX + spacing;
        var y = event.clientY + spacing;
        if (x + tooltip.offsetWidth > window.innerWidth - spacing) {
            x = event.clientX - tooltip.offsetWidth - spacing;
        }
        if (y + tooltip.offsetHeight > window.innerHeight - spacing) {
            y = event.clientY - tooltip.offsetHeight - spacing;
        }

        tooltip.style.left = Math.max(7, x) + 'px';
        tooltip.style.top = Math.max(7, y) + 'px';
    }

    function createMedalImage(medal, index) {
        var image = document.createElement('img');
        image.src = medal.image;
        image.alt = medal.name;
        image.dataset.medalIndex = index;
        image.width = 35;
        image.height = 35;
        image.border = 0;
        image.onmouseover = function (event) { showMedalInfo(this, event, 2); };
        image.onmouseout = function (event) { showMedalInfo(this, event, 0); };

        return image;
    }

    function showMedals() {
        for (var i = 0; i < MedalsOnPage; i++) {
            var cell = document.getElementById('medal_' + i);
            var medalIndex = i + position;
            cell.innerHTML = '';
            if (medals[medalIndex]) {
                cell.appendChild(createMedalImage(medals[medalIndex], medalIndex));
            } else {
                cell.innerHTML = '&nbsp;';
            }
        }
        document.getElementById('medal_l').src = position > 0
            ? '{{ asset('img/medal/medal_l_act.gif') }}'
            : '{{ asset('img/medal/medal_l.gif') }}';
        document.getElementById('medal_r').src = medals[position + MedalsOnPage]
            ? '{{ asset('img/medal/medal_r_act.gif') }}'
            : '{{ asset('img/medal/medal_r.gif') }}';
    }

    function moveMedals(shift) {
        var next = position + shift;
        if (next < 0 || next + MedalsOnPage > medals.length) return;
        position = next;
        showMedals();
    }

    showMedals();
</script>
</body>
</html>
