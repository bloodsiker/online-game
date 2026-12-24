<html>
<head>
    <meta charset="UTF-8">
    @include('partials.google-tag')
    @php
        $seoText = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($page->monster->description))));
    @endphp
    @include('partials.seo', [
        'title' => __(':name [:lvl] — монстр игры :game', ['name' => $page->monster->name, 'lvl' => $page->monster->lvl, 'game' => __('homepage.game_name')]),
        'description' => mb_strlen($seoText) >= 70 ? $seoText : __(':name, :lvl уровень: здоровье :hp, опыт за победу :exp. Где обитает и какую добычу оставляет — бестиарий браузерной MMORPG :game.', ['name' => $page->monster->name, 'lvl' => $page->monster->lvl, 'hp' => $page->monster->hp, 'exp' => $page->monster->exp, 'game' => __('homepage.game_name')]),
        'type' => 'website',
    ])
    <style>
        * { font-family: Tahoma, Geneva, sans-serif; font-size: 11px; }
        .b { font-weight: 700; }
        .bg2 { background-color: #000; background-image: url({{ asset('img/bg/bg2.gif') }}); }
        .regcolor, .regcolor * { color: #955c4a; }
        .common-block { position: relative; }
        .common-block .corner-tl { position: absolute; top: -19px; left: -23px; width: 141px; height: 176px; background: url({{ asset('img/bg/info/common-block-tl.png') }}) 0 0 no-repeat; }
        .common-block__red .corner-tl { background: url({{ asset('img/bg/info/common-block-red-tl.png') }}) 0 0 no-repeat; }
        .common-block .corner-tr { position: absolute; top: -19px; right: -24px; width: 146px; height: 176px; background: url({{ asset('img/bg/info/common-block-tr.png') }}) 0 0 no-repeat; }
        .common-block__red .corner-tr { background: url({{ asset('img/bg/info/common-block-red-tr.png') }}) 0 0 no-repeat; }
        .common-block .corner-bl { position: absolute; bottom: -19px; left: -19px; width: 238px; height: 127px; background: url({{ asset('img/bg/info/common-block-bl.png') }}) 0 0 no-repeat; }
        .common-block__red .corner-bl { background: url({{ asset('img/bg/info/common-block-red-bl.png') }}) 0 0 no-repeat; }
        .common-block .corner-br { position: absolute; bottom: -19px; right: -21px; width: 241px; height: 128px; background: url({{ asset('img/bg/info/common-block-br.png') }}) 0 0 no-repeat; }
        .common-block__red .corner-br { background: url({{ asset('img/bg/info/common-block-red-br.png') }}) 0 0 no-repeat; }
        .common-block .bg-t { height: 41px; margin: 0 39px; text-align: center; background: url({{ asset('img/bg/info/common-block-t.png') }}) 0 100% repeat-x; }
        .common-block .bg-l { background: url({{ asset('img/bg/info/common-block-l.png') }}) 0 0 repeat-y; }
        .common-block .bg-b { height: 41px; margin: 0 39px; background: url({{ asset('img/bg/info/common-block-b.png') }}) 0 0 repeat-x; }
        .common-block .bg-r { padding: 0 39px; background: url({{ asset('img/bg/info/common-block-r.png') }}) 100% 0 repeat-y; }
        .common-header { position: relative; top: 7px; z-index: 1; height: 38px; padding: 0 0 0 192px; background: url({{ asset('img/bg/info/common-header.png') }}) 0 0 no-repeat; }
        .common-header__small { position: relative; top: 11px; z-index: 1; height: 39px; padding: 0 0 0 87px; background: url({{ asset('img/bg/info/common-header-small.png') }}) 0 0 no-repeat; }
        .common-header__small .h-inner { height: 39px; padding: 0 97px 0 10px; background: url({{ asset('img/bg/info/common-header-small.png') }}) 100% -39px no-repeat; }
        .common-header__small .h-txt, .common-header a, .common-header b { color: #faf7b9; }
        .common-header .h-txt { padding: 10px 0 0; font-weight: 700; font-size: 12px; text-align: center; }
        .common-header__small .h-txt { padding: 10px 0 0; font-weight: 700; font-size: 11px; text-align: center; }
        .common-header, .common-header .h-inner, .common-header .h-txt { display: inline-block; }
        .common-block .bg-inner { background: url({{ asset('img/bg/bgg2.gif') }}) repeat; }
        .common-block .bg-inner-l { background: url({{ asset('img/bg/info/common-block-inner-l.png') }}) 0 0 repeat-y; }
        .common-block__red .bg-inner-l { background: url({{ asset('img/bg/info/common-block-inner-red-l.png') }}) 0 0 repeat-y; }
        .common-block .bg-inner-r { background: url({{ asset('img/bg/info/common-block-inner-r.png') }}) 100% 0 repeat-y; }
        .common-block__red .bg-inner-r { background: url({{ asset('img/bg/info/common-block-inner-red-r.png') }}) 100% 0 repeat-y; }
        .common-block .bg-inner-t { margin: 0 12px; background: url({{ asset('img/bg/info/common-block-inner-t.png') }}) 0 0 repeat-x; zoom: 1; }
        .common-block .bg-inner-b { padding: 20px 18px; background: url({{ asset('img/bg/info/common-block-inner-b.png') }}) 0 100% repeat-x; zoom: 1; }
        .common-block .common-content { position: relative; z-index: 2; }
        .mrg-top { margin-top: 7px; }
        .tbl-shp_sml-top { background-image: url({{ asset('img/bg/info/tbl-shp_sml-top.gif') }}); background-repeat: repeat-x; height: 22px; font-size: 1px; }
        .tbl-usi_label-center { background-image: url({{ asset('img/bg/info/tbl-usi_label-center.gif') }}); background-repeat: repeat-x; height: 22px; font-family: Tahoma; font-weight: 700; font-size: 11px; color: #fcf5b7; padding-left: 10px; padding-right: 10px; padding-bottom: 3px; }
        .tbl-usi_left { background-image: url({{ asset('img/bg/info/tbl-usi_left.gif') }}); background-repeat: repeat-y; background-position: right; width: 20px; }
        .tbl-usi_bg { background-image: url({{ asset('img/bg/info/tbl-usi_bg.gif') }}); background-repeat: repeat; }
        .tbl-usi_right { background-image: url({{ asset('img/bg/info/tbl-usi_right.gif') }}); background-repeat: repeat-y; width: 20px; }
        .tbl-shp_sml-bottom { background-image: url({{ asset('img/bg/info/tbl-shp_sml-bottom.gif') }}); background-repeat: repeat-x; height: 18px; font-size: 1px; }
        table.coll { border-collapse: collapse; border-spacing: 0; }
        .brd2-all { border: 1px solid #db9f73; }
        .w100 { width: 100%; }
        .p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
        .p2v, .p2v td { padding-top: 2px; padding-bottom: 2px; }
        .brd2-bt { border-bottom: 1px solid #db9f73; }
        .brd2-top { border-top: 1px solid #db9f73; }
        .bg_l { background-image: url({{ asset('img/bg/info/bg_l.gif') }}); }
        .redd, .redd * { color: #ba0000 !important; }
        a { color: #955c4a; text-decoration: none; }
        a:hover { text-decoration: underline; }
        #artifact_alt .aa-table, #monster_ability_alt .aa-table {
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
        .monster-abilities-grid { overflow: hidden; min-height: 62px; }
        .monster-ability-icon { display: block; float: left; width: 60px; height: 60px; margin: 1px; border: 1px solid #b9774d; background: #2b1b14; }
        .monster-ability-icon:hover { border-color: #f0d08a; }
        .monster-ability-icon img { display: block; width: 60px; height: 60px; object-fit: contain; }
        .monster-drop-grid { display: flex; flex-wrap: wrap; justify-content: flex-start; gap: 5px 2px; padding: 5px 0; }
        .monster-drop-item { width: 72px; text-align: center; }
        .monster-drop-icon { position: relative; display: block; width: 72px; height: 71px; margin: 0 auto; background: url({{ asset('main/images/user-reward-frame.png') }}) no-repeat; }
        .monster-drop-icon img { position: absolute; top: 5px; left: 6px; width: 60px; height: 60px; object-fit: contain; }
        .monster-drop-count { display: block; margin-top: 3px; color: #955c4a; font-size: 10px; font-weight: bold; }
    </style>
    {!! $itemTooltipScript !!}
    <script>
        window.gebi = window.gebi || function (id) { return document.getElementById(id); };
    </script>
    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <script src="{{ asset('js/monster_ability_tooltip.js') }}?v={{ filemtime(public_path('js/monster_ability_tooltip.js')) }}"></script>
</head>
<body class="bg2 regcolor" topmargin="0" leftmargin="0">
<div id="artifact_alt" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 0;top: 0"></div>
<div id="monster_ability_alt" style="width: 300px; display: none; position: fixed; z-index: 10000002; left: 0;top: 0"></div>
<table width="100%" height="100%" cellpadding="0" cellspacing="0" border="0">
    <tbody>
    <tr>
        <td align="center" valign="middle">
            <table height="10%" width="610" border="0" cellspacing="0" cellpadding="0" align="center">
                <tbody>
                @include('partials.info-logo')
                <tr>
                    <td>
                        <div class="common-block common-block__red">
                            <div class="corner-tl"></div>
                            <div class="corner-tr"></div>
                            <div class="corner-bl"></div>
                            <div class="corner-br"></div>
                            <div class="bg-t">
                                <div class="common-header common-header__small">
                                    <div class="h-inner">
                                        <div class="h-txt">{{ $page->monster->name }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-l"><div class="bg-r"><div class="bg-inner"><div class="bg-inner-l"><div class="bg-inner-r"><div class="bg-inner-t"><div class="bg-inner-b">
                            <div class="common-content">

                                @php
                                    $monsterImage = $page->monster->image
                                        ? (\Illuminate\Support\Str::startsWith($page->monster->image, ['http://', 'https://'])
                                            ? $page->monster->image
                                            : asset(ltrim($page->monster->image, '/')))
                                        : 'https://fun-dwar.com/images/data/bots/skelet.jpg';
                                @endphp
                                <table width="490" border="0" cellspacing="0" cellpadding="0" class="mrg-top">
                                    <tbody>
                                    <tr height="22">
                                        <td width="20" align="right" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-left.gif') }}" width="20" height="22" alt></td>
                                        <td class="tbl-shp_sml-top" valign="top" align="center">&nbsp;</td>
                                        <td width="20" align="left" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-right.gif') }}" width="20" height="22" alt></td>
                                    </tr>
                                    <tr>
                                        <td class="tbl-usi_left">&nbsp;</td>
                                        <td class="tbl-usi_bg" align="center" valign="middle" style="padding:4px;">
                                            <img src="{{ $monsterImage }}" width="100%" alt="{{ $page->monster->name }}" border="0" style="display:block;width:100%;height:auto;">
                                        </td>
                                        <td class="tbl-usi_right">&nbsp;</td>
                                    </tr>
                                    <tr height="18">
                                        <td width="20" align="right" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-left.gif') }}" width="20" height="18" alt></td>
                                        <td class="tbl-shp_sml-bottom" valign="top" align="center">&nbsp;</td>
                                        <td width="20" align="left" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-right.gif') }}" width="20" height="18" alt></td>
                                    </tr>
                                    </tbody>
                                </table>

                                @if($page->monster->description)
                                <table width="490" border="0" cellspacing="0" cellpadding="0" class="mrg-top">
                                    <tbody>
                                    <tr height="22">
                                        <td width="20" align="right" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-left.gif') }}" width="20" height="22" alt></td>
                                        <td class="tbl-shp_sml-top" valign="top" align="center">
                                            <table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
                                                <td><img src="{{ asset('img/bg/info/tbl-usi_label-left.gif') }}" width="27" height="22" alt></td>
                                                <td class="tbl-usi_label-center">Описание</td>
                                                <td><img src="{{ asset('img/bg/info/tbl-usi_label-right.gif') }}" width="27" height="22" alt></td>
                                            </tr></tbody></table>
                                        </td>
                                        <td width="20" align="left" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-right.gif') }}" width="20" height="22" alt></td>
                                    </tr>
                                    <tr>
                                        <td class="tbl-usi_left">&nbsp;</td>
                                        <td class="tbl-usi_bg" valign="top" style="padding:6px 4px;text-align:justify;">
                                            {{ $page->monster->description }}
                                        </td>
                                        <td class="tbl-usi_right">&nbsp;</td>
                                    </tr>
                                    <tr height="18">
                                        <td width="20" align="right" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-left.gif') }}" width="20" height="18" alt></td>
                                        <td class="tbl-shp_sml-bottom" valign="top" align="center">&nbsp;</td>
                                        <td width="20" align="left" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-right.gif') }}" width="20" height="18" alt></td>
                                    </tr>
                                    </tbody>
                                </table>
                                @endif

                                @php
                                    // Шкала полосок стихий: 300 — разница, после которой надбавка не растёт (ElementalDamage).
                                    $elementScale = 300;
                                    $attackElement = $page->monster->elementAttack();
                                    $resistElements = collect(\App\Modules\Share\Domain\Enums\Element::cases())
                                        ->map(fn ($element) => ['element' => $element, 'value' => $page->monster->elementResist($element)])
                                        ->filter(fn (array $row) => $row['value'] > 0)
                                        ->values();
                                    $elementBlocks = [
                                        ['title' => __('Владение стихией'), 'rows' => $attackElement ? [['element' => $attackElement, 'value' => $page->monster->elementPower()]] : []],
                                        ['title' => __('Защита от стихий'), 'rows' => $resistElements->all()],
                                    ];
                                @endphp
                                @if($attackElement || $resistElements->isNotEmpty())
                                <table width="490" border="0" cellspacing="0" cellpadding="0" class="mrg-top" style="height:1px;">
                                    <tbody>
                                    <tr>
                                        @foreach($elementBlocks as $block)
                                        <td width="50%" valign="top" style="height:100%;">
                                            <table width="100%" border="0" cellspacing="0" cellpadding="0" style="height:100%;">
                                                <tbody>
                                                <tr height="22">
                                                    <td width="20" align="right" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-left.gif') }}" width="20" height="22" alt></td>
                                                    <td class="tbl-shp_sml-top" valign="top" align="center">
                                                        <table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
                                                            <td><img src="{{ asset('img/bg/info/tbl-usi_label-left.gif') }}" width="27" height="22" alt></td>
                                                            <td class="tbl-usi_label-center" style="white-space:nowrap;">{{ $block['title'] }}</td>
                                                            <td><img src="{{ asset('img/bg/info/tbl-usi_label-right.gif') }}" width="27" height="22" alt></td>
                                                        </tr></tbody></table>
                                                    </td>
                                                    <td width="20" align="left" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-right.gif') }}" width="20" height="22" alt></td>
                                                </tr>
                                                <tr>
                                                    <td class="tbl-usi_left">&nbsp;</td>
                                                    <td class="tbl-usi_bg" valign="top" style="padding:6px 4px;">
                                                        @forelse($block['rows'] as $row)
                                                            @php $percent = min(100, round($row['value'] / $elementScale * 100)); @endphp
                                                            <div class="monster-element" title="{{ $row['element']->label() }}: {{ $row['value'] }}">
                                                                <div class="monster-element__head b">
                                                                    <span style="color: {{ $row['element']->color() }}">{{ $row['element']->label() }}</span>
                                                                    <span style="color: {{ $row['element']->color() }}">{{ $row['value'] }}</span>
                                                                </div>
                                                                <div class="monster-element__bar" role="meter" aria-label="{{ $row['element']->label() }}" aria-valuemin="0" aria-valuemax="{{ $elementScale }}" aria-valuenow="{{ $row['value'] }}">
                                                                    <div class="monster-element__fill" style="width: {{ $percent }}%; background-color: {{ $row['element']->color() }};"></div>
                                                                </div>
                                                            </div>
                                                        @empty
                                                            <div class="monster-element__none">{{ __('Нет') }}</div>
                                                        @endforelse
                                                    </td>
                                                    <td class="tbl-usi_right">&nbsp;</td>
                                                </tr>
                                                <tr height="18">
                                                    <td width="20" align="right" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-left.gif') }}" width="20" height="18" alt></td>
                                                    <td class="tbl-shp_sml-bottom" valign="top" align="center">&nbsp;</td>
                                                    <td width="20" align="left" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-right.gif') }}" width="20" height="18" alt></td>
                                                </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                        @endforeach
                                    </tr>
                                    </tbody>
                                </table>
                                <style>
                                    .monster-element { margin: 2px 0 6px; }
                                    .monster-element:last-child { margin-bottom: 0; }
                                    .monster-element__head { display: flex; justify-content: space-between; gap: 6px; margin-bottom: 2px; }
                                    .monster-element__bar { height: 5px; border: 1px solid #b9a27a; border-radius: 3px; background: #efe6d2; overflow: hidden; }
                                    .monster-element__fill { height: 100%; border-radius: 2px; }
                                    .monster-element__none { color: #8a7a5c; text-align: center; padding: 2px 0; }
                                </style>
                                @endif

                                <table width="490" border="0" cellspacing="0" cellpadding="0" class="mrg-top">
                                    <tbody>
                                    <tr height="22">
                                        <td width="20" align="right" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-left.gif') }}" width="20" height="22" alt></td>
                                        <td class="tbl-shp_sml-top" valign="top" align="center">
                                            <table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
                                                <td><img src="{{ asset('img/bg/info/tbl-usi_label-left.gif') }}" width="27" height="22" alt></td>
                                                <td class="tbl-usi_label-center">Информация</td>
                                                <td><img src="{{ asset('img/bg/info/tbl-usi_label-right.gif') }}" width="27" height="22" alt></td>
                                            </tr></tbody></table>
                                        </td>
                                        <td width="20" align="left" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-right.gif') }}" width="20" height="22" alt></td>
                                    </tr>
                                    <tr>
                                        <td class="tbl-usi_left">&nbsp;</td>
                                        <td class="tbl-usi_bg" valign="top" style="padding:6px 4px;">
                                            <table class="coll w100 p10h p2v brd2-all">
                                                <tbody>
                                                @php $row = 0; @endphp
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Уровень</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $page->monster->lvl }}</td>
                                                </tr>
                                                @if($page->monster->monster_type)
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">{{ __('Раса') }}</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $page->monster->monster_type->icon() }} {{ $page->monster->monster_type->label() }}</td>
                                                </tr>
                                                @endif
                                                @if($page->monster->hp)
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Жизнь</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $page->monster->hp }}</td>
                                                </tr>
                                                @endif
                                                @if($page->monster->min_dmg || $page->monster->max_dmg)
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Урон</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $page->monster->min_dmg }} .. {{ $page->monster->max_dmg }}</td>
                                                </tr>
                                                @endif
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Броня</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $page->monster->getArmor() }}</td>
                                                </tr>
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Магическое сопротивление</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $page->monster->getMagicResistance() }}</td>
                                                </tr>
                                                @if($page->monster->dodge)
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Уворот</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $page->monster->dodge }}</td>
                                                </tr>
                                                @endif
                                                @if($page->monster->critical)
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Крит. удар</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $page->monster->critical }}</td>
                                                </tr>
                                                @endif
                                                @if($page->monster->exp)
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Опыт</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ $page->monster->exp }}</td>
                                                </tr>
                                                @endif
                                                @if($page->monster->min_money || $page->monster->max_money)
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Денежная награда</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right"><img src="{{ asset('img/icon/m_game.gif') }}" width="11" height="11" align="absmiddle">&nbsp;{{ $page->monster->min_money }} .. <img src="{{ asset('img/icon/m_game.gif') }}" width="11" height="11" align="absmiddle">&nbsp;{{ $page->monster->max_money }}</td>
                                                </tr>
                                                @endif
                                                @if($page->habitatMaps !== [])
                                                <tr class="{{ $row++ % 2 === 0 ? 'bg_l' : '' }}">
                                                    <td class="brd2-top brd2-bt b">Карты обитания</td>
                                                    <td class="brd2-top brd2-bt b redd" align="right">{{ implode(', ', $page->habitatMaps) }}</td>
                                                </tr>
                                                @endif
                                                </tbody>
                                            </table>
                                        </td>
                                        <td class="tbl-usi_right">&nbsp;</td>
                                    </tr>
                                    <tr height="18">
                                        <td width="20" align="right" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-left.gif') }}" width="20" height="18" alt></td>
                                        <td class="tbl-shp_sml-bottom" valign="top" align="center">&nbsp;</td>
                                        <td width="20" align="left" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-right.gif') }}" width="20" height="18" alt></td>
                                    </tr>
                                    </tbody>
                                </table>

                                @php
                                    $monsterEffects = $page->monster->effects;
                                    $monsterSkills = $page->monster->mechanics
                                        ->where('is_active', true)
                                        ->sortBy('priority');
                                    // Встроенная пассивка (monsters.passive_type/passive_value, см.
                                    // CombatPassiveType) — не из monster_effects/boss_mechanics, поэтому
                                    // отдельная мини-коллекция из максимум одной записи.
                                    $monsterPassives = $page->monster->passive_type !== null
                                        ? collect([(object) [
                                            'type' => $page->monster->passive_type,
                                            'value' => $page->monster->passive_value,
                                        ]])
                                        : collect();
                                @endphp
                                @if($monsterEffects->isNotEmpty())
                                    @include('monster::info-partials.abilities', ['title' => 'Эффекты', 'abilities' => $monsterEffects, 'kind' => 'effect'])
                                @endif
                                @if($monsterPassives->isNotEmpty())
                                    @include('monster::info-partials.abilities', ['title' => 'Пассивные способности', 'abilities' => $monsterPassives, 'kind' => 'passive'])
                                @endif
                                @if($monsterSkills->isNotEmpty())
                                    @include('monster::info-partials.abilities', ['title' => 'Фазы боя', 'abilities' => $monsterSkills, 'kind' => 'skill'])
                                @endif

                                @if(false && ($monsterEffects->isNotEmpty() || $monsterSkills->isNotEmpty()))
                                <table width="490" border="0" cellspacing="0" cellpadding="0" class="mrg-top">
                                    <tbody>
                                    <tr height="22">
                                        <td width="20" align="right" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-left.gif') }}" width="20" height="22" alt></td>
                                        <td class="tbl-shp_sml-top" valign="top" align="center">
                                            <table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
                                                <td><img src="{{ asset('img/bg/info/tbl-usi_label-left.gif') }}" width="27" height="22" alt></td>
                                                <td class="tbl-usi_label-center">Эффекты и навыки</td>
                                                <td><img src="{{ asset('img/bg/info/tbl-usi_label-right.gif') }}" width="27" height="22" alt></td>
                                            </tr></tbody></table>
                                        </td>
                                        <td width="20" align="left" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-right.gif') }}" width="20" height="22" alt></td>
                                    </tr>
                                    <tr>
                                        <td class="tbl-usi_left">&nbsp;</td>
                                        <td class="tbl-usi_bg" valign="top" style="padding:6px 4px;">
                                            <table width="100%" cellspacing="0" cellpadding="0" border="0"><tbody><tr>
                                                <td width="50%" valign="top" style="padding-right:3px;">
                                                    <table class="coll w100 p10h p2v brd2-all"><tbody>
                                                    <tr><td class="brd2-top brd2-bt b" colspan="2">Эффекты</td></tr>
                                                    @forelse($monsterEffects as $effect)
                                                    <tr class="{{ $loop->even ? 'bg_l' : '' }}">
                                                        <td class="brd2-top brd2-bt" width="30" align="center">
                                                            @if($effect->image)
                                                                <img src="{{ $effect->image }}" width="22" height="22" alt="{{ $effect->name }}" style="object-fit:contain;vertical-align:middle;">
                                                            @else
                                                                {{ $effect->resolvedActiveType()?->emoji() ?? '⚠️' }}
                                                            @endif
                                                        </td>
                                                        <td class="brd2-top brd2-bt"><b>{{ $effect->name }}</b><br><span class="redd">{{ $effect->pivot->chance }}% · {{ $effect->pivot->duration_seconds }} сек.</span></td>
                                                    </tr>
                                                    @empty
                                                    <tr><td class="brd2-top brd2-bt" colspan="2">Нет</td></tr>
                                                    @endforelse
                                                    </tbody></table>
                                                </td>
                                                <td width="50%" valign="top" style="padding-left:3px;">
                                                    <table class="coll w100 p10h p2v brd2-all"><tbody>
                                                    <tr><td class="brd2-top brd2-bt b">Навыки</td></tr>
                                                    @forelse($monsterSkills as $skill)
                                                    <tr class="{{ $loop->even ? 'bg_l' : '' }}">
                                                        <td class="brd2-top brd2-bt"><b>{{ $skill->getIcon() }} {{ $skill->getLabel() }}</b>
                                                            @if($skill->trigger_hp_percent !== null)
                                                                <br><span class="redd">при {{ $skill->trigger_hp_percent }}% здоровья</span>
                                                            @elseif($skill->trigger_turn !== null)
                                                                <br><span class="redd">на {{ $skill->trigger_turn }} ходу</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    @empty
                                                    <tr><td class="brd2-top brd2-bt">Нет</td></tr>
                                                    @endforelse
                                                    </tbody></table>
                                                </td>
                                            </tr></tbody></table>
                                        </td>
                                        <td class="tbl-usi_right">&nbsp;</td>
                                    </tr>
                                    <tr height="18">
                                        <td width="20" align="right" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-left.gif') }}" width="20" height="18" alt></td>
                                        <td class="tbl-shp_sml-bottom" valign="top" align="center">&nbsp;</td>
                                        <td width="20" align="left" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-right.gif') }}" width="20" height="18" alt></td>
                                    </tr>
                                    </tbody>
                                </table>
                                @endif

                                @if($page->monster->items->isNotEmpty())
                                <table width="490" border="0" cellspacing="0" cellpadding="0" class="mrg-top">
                                    <tbody>
                                    <tr height="22">
                                        <td width="20" align="right" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-left.gif') }}" width="20" height="22" alt></td>
                                        <td class="tbl-shp_sml-top" valign="top" align="center">
                                            <table border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">
                                                <td><img src="{{ asset('img/bg/info/tbl-usi_label-left.gif') }}" width="27" height="22" alt></td>
                                                <td class="tbl-usi_label-center">Возможные ценности</td>
                                                <td><img src="{{ asset('img/bg/info/tbl-usi_label-right.gif') }}" width="27" height="22" alt></td>
                                            </tr></tbody></table>
                                        </td>
                                        <td width="20" align="left" valign="bottom"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-top-right.gif') }}" width="20" height="22" alt></td>
                                    </tr>
                                    <tr>
                                        <td class="tbl-usi_left">&nbsp;</td>
                                        <td class="tbl-usi_bg" valign="top" style="padding:6px 4px;">
                                            <div class="monster-drop-grid">
                                                @foreach($page->monster->items as $item)
                                                <div class="monster-drop-item">
                                                    <a class="monster-drop-icon" data-id="{{ (int) $item->id }}"
                                                       href="{{ route('items.info.share', ['id' => $item->id]) }}"
                                                       title="{{ $item->name }}"
                                                       onmouseover="showItemInfo(this,event,2)"
                                                       onmouseout="showItemInfo(this,event,0)"
                                                       onclick="window.open(this.href,'','width=730,height=550,location=no,menubar=no,resizable=yes,scrollbars=yes,status=no,toolbar=no');return false;">
                                                        <img src="{{ $item->image ?: asset('img/bg/empty_slot.gif') }}" alt="{{ $item->name }}">
                                                    </a>
                                                    <span class="monster-drop-count">
                                                        @if($item->pivot->min_count != $item->pivot->max_count)
                                                            {{ $item->pivot->min_count }}–{{ $item->pivot->max_count }} шт.
                                                        @else
                                                            {{ $item->pivot->min_count }} шт.
                                                        @endif
                                                    </span>
                                                </div>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="tbl-usi_right">&nbsp;</td>
                                    </tr>
                                    <tr height="18">
                                        <td width="20" align="right" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-left.gif') }}" width="20" height="18" alt></td>
                                        <td class="tbl-shp_sml-bottom" valign="top" align="center">&nbsp;</td>
                                        <td width="20" align="left" valign="top"><img src="{{ asset('img/bg/info/tbl-shp_sml-corner-bottom-right.gif') }}" width="20" height="18" alt></td>
                                    </tr>
                                    </tbody>
                                </table>
                                @endif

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
</body>
</html>
