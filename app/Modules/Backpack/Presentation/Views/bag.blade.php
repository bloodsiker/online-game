<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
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
        }
        body {
            height: 100%;
            margin: 0;
            color: #000;
            font-family: Tahoma;
            font-size: 11px;
        }
        a {
            color: #000000;
        }
        a:hover{
            color: #353434
        }
        .hero-itm {
            padding: 1px;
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
            font-size: 12px;
            position: absolute;
            padding: 0;
            top: 18px;
            left: -5px;
            text-align: center;
            background: url({{ asset('img/bg/backpack/slot_button.png') }}) center center / 100% 100% no-repeat;
            width: 60px;
            height: 13px;
            line-height: 13px;
            text-decoration: none;
            display: none;
        }
        .item-put-off:hover {
            filter: brightness(1.08);
        }
        td.item-hero {
            position: relative
        }
        td.item-hero:hover .item-put-off {
            display: block;
        }
    </style>

    {!! $playerStatsScript !!}
    {!! $itemTooltipScript !!}

    <script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
    <script src="{{ asset('js/lib/Sortable.min.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
</head>
<body class="regcolor">

<table cellspacing="0" cellpadding="10" width="100%" height="100%" id="backpack-layout">
    <tbody>
    <tr valign="top">
        <td>
            <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0">
                <tbody>
                <tr height="22">
                    <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
                    <td class="tbl-shp-sml tt" valign="top" align="center">

                        <table border="0" cellspacing="0" cellpadding="0" style="position: relative; top: -2px;">
                            <tbody>
                            @php
                                $btnLeft1 = 'img/bg/btn/btn-left1.gif';
                                $btnCenter1 = 'img/bg/btn/btn-cent1.gif';
                                $btnRight1 = 'img/bg/btn/btn-right1.gif';

                                $btnLeft2 = 'img/bg/btn/btn-left2.gif';
                                $btnCenter2 = 'img/bg/btn/btn-cent2.gif';
                                $btnRight2 = 'img/bg/btn/btn-right2.gif';
                            @endphp
                            <tr height="21">
                                <td width="19"><img id="left_1" src="{{ asset($data->getGroup() === 'main' ? $btnLeft2 : $btnLeft1) }}" width="19" height="21"><br></td>
                                <td id="tab_1" align="center" style="background: url({{ asset($data->getGroup() === 'main' ? $btnCenter2 : $btnCenter1) }}) center top repeat-x; padding: 0px 2px 4px;">
                                    <a id="center_1" href="{{ route('backpack.bag', ['group' => 'main']) }}" title="{{ __("Доспехи, инструменты, амулеты и прочие полезные вещи") }}" class="{{ $data->getGroup() === 'main' ? 'btn_2' : 'btn_1' }}">{{ __("Вещи") }}</a>
                                </td>
                                <td width="19"><img id="right_1" src="{{ asset($data->getGroup() === 'main' ? $btnRight2 : $btnRight1) }}" width="19" height="21"><br></td>

                                <td width="19"><img id="left_misc" src="{{ asset($data->getGroup() === 'misc' ? $btnLeft2 : $btnLeft1) }}" width="19" height="21"><br></td>
                                <td id="tab_misc" align="center" style="background: url({{ asset($data->getGroup() === 'misc' ? $btnCenter2 : $btnCenter1) }}) center top repeat-x; padding: 0px 2px 4px;">
                                    <a id="center_misc" href="{{ route('backpack.bag', ['group' => 'misc']) }}" title="{{ __("Разное") }}" class="{{ $data->getGroup() === 'misc' ? 'btn_2' : 'btn_1' }}">{{ __("Разное") }}</a></td>
                                <td width="19"><img id="right_misc" src="{{ asset($data->getGroup() === 'misc' ? $btnRight2 : $btnRight1) }}" width="19" height="21"><br></td>

                                <td width="19"><img id="left_2" src="{{ asset($data->getGroup() === 'key' ? $btnLeft2 : $btnLeft1) }}" width="19" height="21"><br></td>
                                <td id="tab_2" align="center" style="background: url({{ asset($data->getGroup() === 'key' ? $btnCenter2 : $btnCenter1) }}) center top repeat-x; padding: 0px 2px 4px;">
                                    <a id="center_2" href="{{ route('backpack.bag', ['group' => 'key']) }}" title="{{ __("Квестовые предметы") }}" class="{{ $data->getGroup() === 'key' ? 'btn_2' : 'btn_1' }}">{{ __("Ключи") }}</a></td>
                                <td width="19"><img id="right_2" src="{{ asset($data->getGroup() === 'key' ? $btnRight2 : $btnRight1) }}" width="19" height="21"><br></td>

                                <td width="19"><img id="left_2" src="{{ asset($data->getGroup() === 'quest' ? $btnLeft2 : $btnLeft1) }}" width="19" height="21"><br></td>
                                <td id="tab_2" align="center" style="background: url({{ asset($data->getGroup() === 'quest' ? $btnCenter2 : $btnCenter1) }}) center top repeat-x; padding: 0px 2px 4px;">
                                    <a id="center_2" href="{{ route('backpack.bag', ['group' => 'quest']) }}" title="{{ __("Квестовые предметы") }}" class="{{ $data->getGroup() === 'quest' ? 'btn_2' : 'btn_1' }}">{{ __("Квесты") }}</a></td>
                                <td width="19"><img id="right_2" src="{{ asset($data->getGroup() === 'quest' ? $btnRight2 : $btnRight1) }}" width="19" height="21"><br></td>

                                <td width="19"><img id="left_3" src="{{ asset($data->getGroup() === 'artifact' ? $btnLeft2 : $btnLeft1) }}" width="19" height="21"><br></td>
                                <td id="tab_3" align="center" style="background: url({{ asset($data->getGroup() === 'artifact' ? $btnCenter2 : $btnCenter1) }}) center top repeat-x; padding: 0px 2px 4px;">
                                    <a id="center_3" href="{{ route('backpack.bag', ['group' => 'artifact']) }}" title="{{ __("Артефакты") }}" class="{{ $data->getGroup() === 'artifact' ? 'btn_2' : 'btn_1' }}">{{ __("Артефакты") }}</a></td>
                                <td width="19"><img id="right_3" src="{{ asset($data->getGroup() === 'artifact' ? $btnRight2 : $btnRight1) }}" width="19" height="21"><br></td>

                                <td width="19"><img id="left_4" src="{{ asset($data->getGroup() === 'gift' ? $btnLeft2 : $btnLeft1) }}" width="19" height="21"><br></td>
                                <td id="tab_4" align="center" style="background: url({{ asset($data->getGroup() === 'gift' ? $btnCenter2 : $btnCenter1) }}) center top repeat-x; padding: 0px 2px 4px;">
                                    <a id="center_4" href="{{ route('backpack.bag', ['group' => 'gift']) }}" title="{{ __("Подаренные Вам подарки") }}" class="{{ $data->getGroup() === 'gift' ? 'btn_2' : 'btn_1' }}">{{ __("Подарки") }}</a></td>
                                <td width="19"><img id="right_4" src="{{ asset($data->getGroup() === 'gift' ? $btnRight2 : $btnRight1) }}" width="19" height="21"><br></td>
                            </tr>
                            </tbody>
                        </table>

                    </td>
                    <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
                </tr>
                <tr>
                    <td class="tbl-shp-sides ls">&nbsp;</td>
                    <td class="tbl-usi_bg" valign="top" style="padding: 6px 4px 6px 4px ">

                        <style>
                            table.coll {
                                border-collapse: collapse;
                                border-spacing: 0;
                            }
                            .p10h, .p10h td {
                                padding-left: 10px;
                                padding-right: 10px;
                            }
                            .brd2-all {
                                border: 1px solid #DB9F73;
                            }
                            .w100 {
                                width: 100%;
                            }
                            .p2v, .p2v td {
                                padding-top: 2px;
                                padding-bottom: 2px;
                            }
                            .bg_l {
                                background-image: url(/img/bg/bg_l.gif);
                            }
                            .lscroll {
                                scrollbar-3dlight-color: #E2D9C3;
                                scrollbar-arrow-color: #760000;
                                scrollbar-base-color: #FFE2A8;
                                scrollbar-darkshadow-color: #4F3224;
                                scrollbar-face-color: #FFE2A8;
                                scrollbar-highlight-color: #FFFFFF;
                                scrollbar-shadow-color: #CF805F;
                                scrollbar-track-color: #FFFBD6;
                            }
                            .backpack-inventory {
                                display: flex;
                                flex-direction: column;
                                gap: 14px;
                                min-width: 0;
                            }
                            .backpack_overflow {
                                position: relative;
                                z-index: 10;
                                min-width: 0;
                            }
                            .backpack-categories {
                                display: flex;
                                flex-direction: column;
                                gap: 16px;
                                min-width: 0;
                            }
                            .bag_section {
                                display: flex;
                                flex-direction: column;
                                gap: 10px;
                                min-width: 0;
                            }
                            .bag-section__heading {
                                margin: 0 auto;
                            }
                            .backpack_list {
                                display: grid;
                                grid-template-columns: repeat(auto-fill, 70px);
                                grid-auto-rows: 70px;
                                gap: 0px;
                                margin: 0;
                                padding: 0;
                                min-height: 70px;
                                list-style: none;
                            }
                            .backpack_list::before,
                            .backpack_list::after {
                                display: none;
                            }
                            .backpack_list > li {
                                height: 71px;
                                width: 72px;
                                margin: 0;
                                float: none;
                                position: relative;
                            }
                            .backpack_list > li.item {
                                cursor: pointer;
                            }
                            .backpack_list li.item > table {
                                position: absolute;
                                top: 5px;
                                left: 6px;
                                z-index: 1;
                                margin: 0;
                                background-size: cover;
                            }
                            .backpack_list li.item::after {
                                content: '';
                                position: absolute;
                                inset: 0;
                                z-index: 2;
                                width: 72px;
                                height: 71px;
                                background: url({{ asset('main/images/user-reward-frame.png') }}) 0 0 no-repeat;
                                pointer-events: none;
                            }
                            .bpdig {
                                border: solid 1px #6f4a24 !important;
                                background-color: #6e534c !important;
                                width: 34px !important;
                                height: 12px !important;
                                color: #f6d9a6 !important;
                                font-weight: bold !important;
                                margin: 2px !important;
                                text-align: center !important;
                                font-size: 10px;
                            }
                            .pctntr {
                                background-position: center;
                                background-repeat: no-repeat;
                            }

                            .tbl-usi-hdr {
                                background: url(/img/bg/tbl-usi-hdr.gif) no-repeat;
                                font-family: tahoma, sans-serif;
                                height: 22px;
                            }
                            .tbl-usi-hdr.lc {
                                background-position: left -25px;
                                width: 27px;
                            }
                            .tbl-usi-hdr.lc b, .tbl-usi-hdr.rc b {
                                display: block;
                                height: 22px;
                                font-size: 0;
                                overflow: hidden;
                                width: 27px;
                            }
                            .tbl-usi-hdr.mbg {
                                background-position: center -50px;
                                background-repeat: repeat-x;
                                color: #FCF5B7;
                                font-size: 11px;
                                font-weight: bold;
                                height: 16px;
                                padding: 1px 10px 5px 10px;
                                line-height: 16px;
                                vertical-align: middle;
                            }
                            .tbl-usi-hdr.rc {
                                background-position: right 0;
                                width: 27px;
                            }
                        </style>


                        <table width="100%" height="100%" border="0" cellspacing="0" cellpadding="0" align="center">
                            <tbody>
                            <tr height="100%">
                                <td class="" align="left" valign="top">
                                    <script>
                                        var ask_amount_title = null;

                                        function ask_amount(func, mx, title, id, action) {
                                            ask_amount_title = ask_amount_title || $('#ask_amount_title');
                                            var div = gebi('cart_amount_div');
                                            if (!func) {
                                                div.style.display = 'none';
                                                frame_content_hider.hide();
                                                return;
                                            }

                                            try {
                                                if (no_spros_drop_artifacts_adv !== undefined && no_spros_drop_artifacts_adv === true) { //Кидать максимум не спрашивать хули
                                                    func(mx || 1, id);
                                                    return false;
                                                }
                                            } catch (e) {
                                            }

                                            gebi('cart_amount').value = 1;
                                            var cart_amount_form = gebi('cart_amount_form');
                                            var onsubmit = function () {
                                                onsubmit = function () {
                                                };
                                                cart_amount_form.onsubmit = function () {
                                                    return false;
                                                };
                                                func(gebi('cart_amount').value, id);
                                                return false;
                                            };

                                            var input = $('#cart_amount');
                                            var max_val = parseInt(mx);
                                            if (max_val) {
                                                input.data('min-value', 1);
                                                input.data('max-value', max_val);
                                            } else {
                                                $('#cart_amount_sell_cnt').text('');
                                                input.data('max-value', 1);
                                                input.data('min-value', 1);
                                            }
                                            input[0].onkeyup = counter_controller.keypress;
                                            counter_controller.change(input);

                                            $(document).unbind('keyup');
                                            $(document).on('keyup', function (e) {
                                                if (e.keyCode == 13) { // Enter
                                                    $(this).unbind('keyup');
                                                    onsubmit();
                                                } else if (e.keyCode == 27) { // Esc
                                                    $(this).unbind('keyup');
                                                    ask_amount();
                                                }
                                            });

                                            cart_amount_form.onsubmit = onsubmit;
                                            gebi('cart_amount_all').onclick = function () {
                                                this.onclick = function () {
                                                };
                                                gebi('cart_amount').value = mx;
                                                counter_controller.change(input);
                                            };

                                            div.style.display = 'block';
                                            div.style.top = document.body.scrollTop + (document.body.clientHeight - div.offsetHeight) / 2;
                                            div.style.left = document.body.scrollLeft + (document.body.clientWidth - div.offsetWidth) / 2;

                                            gebi('cart_amount').focus();

                                            if (id) {
                                                var artifact_alt = get_art_alt('AA_' + id);
                                                var title = artifact_alt.title || '';
                                                var artifact_color = artifact_alt.color;
                                                console.log(artifact_alt);

                                                var art = gebi('art_amount');
                                                art.innerHTML = '<img src="' + (artifact_alt.picture != undefined ? artifact_alt.picture : artifact_alt.image) + '">';

                                                if (artifact_alt) $('#ask_confirm_type_amount').text(artifact_alt.kind);
                                                (artifact_alt.lev) ? $('#ask_confirm_level_amount').text(artifact_alt.lev.value) : $('#ask_confirm_level_amount').text(0);
                                            }

                                            $('#cart_amount_cnt').text(mx);


                                            $('#ask_confirm_title_amount').html(title).css('color', artifact_color);
                                            frame_content_hider.show();

                                            if (action) {
                                                $('#action_title_amount').html(action);
                                                if (action == 'Перемещение предмета') {
                                                    $('#ask_confirm_ok_container').html('<b class="butt1 pointer"><b><input value="' + gameTranslate("Переместить") + '" type="submit" onClick="ask_amount();" style="width: 100px;" class="redd" ></b></b>');
                                                } else if (action == 'Вернуть предмет в казну') {
                                                    $('#ask_amount_title').html(gameTranslate("Вы уверены, что хотите вернуть предмет в казну?"));
                                                    $('#ask_confirm_ok_container').html('<b class="butt1 pointer"><b><input value="Ok" type="submit" onClick="ask_amount();" style="width: 100px;" class="redd" ></b></b>');
                                                } else if (action == '' + gameTranslate("Переместить") + ' предмет') {
                                                    $('#ask_amount_title').html(gameTranslate("Вы уверены, что хотите переместить предмет?"));
                                                    $('#ask_confirm_ok_container').html('<b class="butt1 pointer"><b><input value="Ok" type="submit" onClick="ask_amount();" style="width: 100px;" class="redd" ></b></b>');
                                                } else {
                                                    $('#ask_confirm_ok_container').html('<b class="butt1 pointer"><b><input value="' + gameTranslate("Добавить") + '" type="submit" onClick="ask_amount();" style="width: 100px;" class="redd" ></b></b>');
                                                }
                                            } else {
                                                $('#action_title_amount').html(gameTranslate("Видалення предмета"));
                                                $('#ask_amount_title').html(gameTranslate("Ви впевнені що хочете викинути?"));
                                                $('#ask_confirm_ok_container').html('<b class="butt1 pointer"><b><input value="' + gameTranslate("Викинути") + '" type="submit" onClick="ask_amount();" style="width: 100px;" class="redd" ></b></b>');
                                            }
                                        }
                                    </script>
                                    <form id="cart_amount_form">
                                        <div id="cart_amount_div" class="backpack-drop-dialog" style="display: none; position: fixed; z-index: 9999;">
                                            <div class="popup_global_container">
                                                <div class="popup-top-left">
                                                    <div class="popup-top-right">
                                                        <div class="popup-top-center">

                                                            <div class="popup_global_title"
                                                                 id="action_title_amount"></div>

                                                        </div>
                                                    </div>
                                                    <div class="popup_global_close_btn" onclick="closeDropPopup();"></div>
                                                </div>

                                                <div class="popup-left-center">
                                                    <div class="popup-right-center">

                                                        <div class="popup_global_content" style="padding: 20px;">
                                                            <div id="ask_amount_title" class="redd"
                                                                 style="text-align: center;"></div>
                                                            <span id="action_description_amount"></span>
                                                            <div class="popup-artifact">
                                                                <div class="popup-artifact__dsc">
                                                                    <span id="art_amount"
                                                                          class="popup-artifact__img"></span>
                                                                    <div id="ask_confirm_title_amount"
                                                                         class="popup-artifact__title popup-artifact__left"></div>
                                                                    <span id="ask_confirm_type_amount" hidden></span>
                                                                    <span id="ask_confirm_level_amount" hidden></span>
                                                                    <div id="price_container_amount"
                                                                         style="display: none">{{ __("Цена:") }} <span
                                                                            id="price_amount"></span></div>
                                                                </div>
                                                            </div>

                                                            <div id="drop-qty-row" style="padding: 0 11px;">
                                                                <div class="cart-amount-sell-price"
                                                                     style="text-align: left;">
                                                                    <div>
                                                                        <b>{{ __("Количество:") }}</b>
                                                                        <span class="cart-amount-input-cont">
											<span class="b-input">
												<span class="b-input__inner">
													<span class="arrow left left-disabled"
                                                          onclick="counter_controller.left(this);"
                                                          title="{{ __("Уменьшить кол-во") }}"></span>
													<span class="arrow right" onclick="counter_controller.right(this);"
                                                          title="{{ __("Увеличить кол-во") }}"></span>
														<input id="cart_amount" type="text" value="1"
                                                               class="cart_amount_sell_input"
                                                               onchange="counter_controller.change(this, event);"
                                                               autocomplete="off"
                                                               onkeypress="counter_controller.keypress(this, event);">
												</span>
											</span>
										</span>
                                                                        <span class="backpack-drop-dialog__total">{{ __("из") }} <span id="cart_amount_cnt"></span></span>
                                                                        <b class="butt1 pointer"><b><input value="{{ __("Все") }}"
                                                                                                           type="button"
                                                                                                           style="width: 100px;"
                                                                                                           class="redd"
                                                                                                           id="cart_amount_all"></b></b>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="backpack-drop-dialog__actions">
                                                                <span id="ask_confirm_ok_container"></span>
                                                                <b class="butt1 pointer"><b><input value="{{ __("Отмена") }}"
                                                                                                   type="button"
                                                                                                   onclick="closeDropPopup();"
                                                                                                   style="width: 100px;"
                                                                                                   class="redd"></b></b>
                                                            </div>
                                                        </div>

                                                    </div>
                                                </div>

                                                <div class="popup-left-bottom">
                                                    <div class="popup-right-bottom">
                                                        <div class="popup-bottom-center"></div>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                    </form>
                                    <script>

                                        var ask_amount_sell_title = null;

                                        var counter_controller = {
                                            _input: function (el) {
                                                return el.parentNode.querySelector('input');
                                            },
                                            _inner: function (el) {
                                                // el may be arrow span or input — climb to .b-input__inner
                                                var node = el.parentNode;
                                                while (node && !node.classList.contains('b-input__inner')) node = node.parentNode;
                                                return node;
                                            },
                                            left: function (el) {
                                                if (el.classList.contains('left-disabled')) return false;
                                                var input = counter_controller._input(el);
                                                var value = parseInt(input.value) - 1;
                                                if (value >= 1) input.value = value;
                                                counter_controller.change(input);
                                                return false;
                                            },
                                            right: function (el) {
                                                if (el.classList.contains('right-disabled')) return false;
                                                var input = counter_controller._input(el);
                                                var max   = parseInt(input.getAttribute('data-max-value')) || 1;
                                                var value = parseInt(input.value) + 1;
                                                if (value <= max) input.value = value;
                                                counter_controller.change(input);
                                                return false;
                                            },
                                            keypress: function (e) {
                                                var key = e.keyCode || e.which;
                                                if (key === 38) {
                                                    counter_controller.right(this.parentNode.querySelector('.arrow.right'));
                                                } else if (key === 40) {
                                                    counter_controller.left(this.parentNode.querySelector('.arrow.left'));
                                                } else {
                                                    counter_controller.change(this);
                                                }
                                                return false;
                                            },
                                            change: function (el) {
                                                var inner = counter_controller._inner(el);
                                                if (!inner) return false;
                                                var input = inner.querySelector('input');
                                                var min   = parseInt(input.getAttribute('data-min-value')) || 0;
                                                var max   = parseInt(input.getAttribute('data-max-value')) || 1;
                                                var value = parseInt(input.value) || 1;
                                                if (value >= max) { value = max; inner.querySelector('.arrow.right').classList.add('right-disabled'); }
                                                if (value <= min) { value = min; inner.querySelector('.arrow.left').classList.add('left-disabled'); }
                                                if (value > min)  { inner.querySelector('.arrow.left').classList.remove('left-disabled'); }
                                                if (value < max)  { inner.querySelector('.arrow.right').classList.remove('right-disabled'); }
                                                input.value = value;
                                                return false;
                                            }
                                        }
                                    </script>
                                    <form style="display: none; position: absolute; z-index: 9999;"
                                          id="cart_amount_sell_form">
                                        <div id="cart_amount_sell_div">
                                            <div class="popup_global_container">
                                                <div class="popup-top-left">
                                                    <div class="popup-top-right">
                                                        <div class="popup-top-center">

                                                            <div class="popup_global_title" id="action_title_sell">
                                                                {{ __("Продаж предмета") }}
                                                            </div>

                                                        </div>
                                                    </div>
                                                    <div class="popup_global_close_btn"
                                                         onclick="ask_amount_sell();"></div>
                                                </div>

                                                <div class="popup-left-center">
                                                    <div class="popup-right-center">

                                                        <div class="popup_global_content" style="padding: 20px;">
                                                            <div id="action_ask_confirm_sell" class="redd"
                                                                 style="text-align: center;"></div>
                                                            <span id="action_description_sell"></span>
                                                            <div class="popup-artifact">
                                                                <div class="popup-artifact__dsc">
                                                                    <span id="art_sell"
                                                                          class="popup-artifact__img"></span>
                                                                    <div id="ask_confirm_title_sell"
                                                                         class="popup-artifact__title popup-artifact__left"
                                                                         style="color: rgb(255, 0, 0);"></div>
                                                                    <div><img src="{{ asset('img/icon/tbl-shp_item-icon.gif') }}"
                                                                              width="11" height="10"
                                                                              class="tbl-shp_item-ico" alt=""> <span
                                                                            id="ask_confirm_type_sell"></span></div>
                                                                    <div><img src="{{ asset('img/icon/tbl-shp_level-icon.gif') }}"
                                                                              width="11" height="10"
                                                                              class="tbl-shp_item-ico" alt=""> {{ __("Рівень") }}
                                                                        <span id="ask_confirm_level_sell">0</span></div>
                                                                    <div id="price_container_sell"
                                                                         style="display: none">{{ __("Ціна:") }} <span
                                                                            id="price_sell"></span></div>
                                                                </div>
                                                            </div>

                                                            <div style="padding: 0 11px;">
                                                                <div id="cart_amount_sell_price"
                                                                     class="cart-amount-sell-price"
                                                                     style="text-align: left;">
                                                                    <div>
                                                                        <b>{{ __("Кількість:") }}</b>
                                                                        <span class="cart-amount-input-cont">
											<span class="b-input">
												<span class="b-input__inner">
													<span class="arrow left left-disabled"
                                                          onclick="counter_controller.left(this);"
                                                          title="{{ __("Уменьшить кол-во") }}"></span>
													<span class="arrow right" onclick="counter_controller.right(this);"
                                                          title="{{ __("Увеличить кол-во") }}"></span>
														<input id="cart_amount_sell" type="text" value="1"
                                                               class="cart_amount_sell_input"
                                                               onchange="counter_controller.change(this, event);"
                                                               autocomplete="off"
                                                               onkeypress="counter_controller.keypress(this, event);">
												</span>
											</span>
										</span>
                                                                        {{ __("із") }} <span id="cart_amount_sell_cnt">3</span>
                                                                        <b class="butt1 pointer"><b><input value="{{ __("Все") }}"
                                                                                                           type="button"
                                                                                                           style="width: 100px;"
                                                                                                           class="redd"
                                                                                                           id="cart_amount_sell_all"></b></b>
                                                                    </div>

                                                                    <div>
                                                                        <b>{{ __("Ціна:") }}</b> <span class="current_price"></span><span
                                                                            class="error" style="display: none;"></span>
                                                                    </div>
                                                                </div>

                                                                <div
                                                                    style="clear: both; margin-top: 10px; text-align: left;">
                                                                    <b class="butt1 pointer"><b><input value="{{ __("Продати") }}"
                                                                                                       type="submit"
                                                                                                       onclick="ask_amount_sell();"
                                                                                                       style="width: 100px;"
                                                                                                       class="redd"></b></b>
                                                                    <b class="butt1 pointer"><b><input value="{{ __("Відміна") }}"
                                                                                                       type="button"
                                                                                                       onclick="ask_amount_sell();"
                                                                                                       style="width: 100px;"
                                                                                                       class="redd"></b></b>
                                                                </div>
                                                            </div>
                                                        </div>

                                                    </div>
                                                </div>

                                                <div class="popup-left-bottom">
                                                    <div class="popup-right-bottom">
                                                        <div class="popup-bottom-center"></div>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                    </form>

                                    <script>

                                        var ask_confirm_title = null;
                                        var ask_confirm_title_actions = {
                                            "3": {
                                                "title": gameTranslate("ВИКИНУТИ"),
                                                "title_popup": gameTranslate("Удаление предмета")
                                            },
                                            "5": {
                                                "title": gameTranslate("ПРОДАТИ"),
                                                "price_block": gameTranslate("Цена продажи"),
                                                "title_popup": gameTranslate("Продажа предмета")
                                            },
                                            "perp": {
                                                "title": gameTranslate("ОСТАВИТЬ у себя НАВСЕГДА"),
                                                "price_block": gameTranslate("Стоимость")
                                            }
                                        };

                                        function ask_confirm(func, params) {
                                            ask_confirm_title = ask_confirm_title || $('#ask_confirm_title');

                                            var div = gebi('cart_confirm_div'), action_block = gebi('action_title');
                                            if (!func) {
                                                div.style.display = 'none';
                                                frame_content_hider.hide();
                                                return;
                                            }

                                            $(document).unbind('keyup');
                                            $(document).on('keyup', function (e) {
                                                if (e.keyCode == 13) { // Enter
                                                    $(this).unbind('keyup');
                                                    $('#cart_confirm_ok').trigger('click');
                                                } else if (e.keyCode == 27) { // Esc
                                                    $(this).unbind('keyup');
                                                    ask_confirm();
                                                }
                                            });

                                            var btn_name = '';

                                            if (params.action == 'drop') {
                                                $('#ask_confirm_ok_container_btn').html('<b class="butt1 pointer"><b><input value="' + gameTranslate("Викинути") + '" type="submit" onClick="if(document._submit)return false;document._submit=true;" class="redd" ID="cart_confirm_ok" style="width: 100px;"></b></b>');
                                            } else if (params.action == 'sell') {
                                                btn_name = gameTranslate("Продати");
                                                $('#ask_confirm_ok_container_btn').html('<b class="butt1 pointer"><b><input value="' + gameTranslate("Продати") + '" type="submit" onClick="if(document._submit)return false;document._submit=true;" class="redd" ID="cart_confirm_ok" style="width: 100px;"></b></b>');
                                            } else {
                                                $('#ask_confirm_ok_container_btn').html('<b class="butt1 pointer"><b><input value="Ok" type="submit" onClick="if(document._submit)return false;document._submit=true;" class="redd" ID="cart_confirm_ok" style="width: 100px;"></b></b>');
                                            }

                                            var cart_confirm_ok = gebi('cart_confirm_ok');
                                            cart_confirm_ok.onclick = function () {
                                                this.onclick = function () {
                                                };
                                                func();
                                            };

                                            var action_price = gebi('action_price');
                                            action_price.style.display = 'none';

                                            var action_description = gebi('action_description');
                                            action_description.style.display = 'none';

                                            if (params) {
                                                var title = params.title || '';
                                                var action_title = params.action || {};
                                                var prices = params.prices || {};
                                                var artifact_id = params.artifact_id || null;
                                                var description = params.description || null;

                                                if (artifact_id) {
                                                    var artifact_alt = get_art_alt('AA_' + artifact_id);
                                                    var artifact_color = artifact_alt.color;
                                                }

                                                var action = action_title ? ask_confirm_title_actions[action_title] : {};

                                                if (params.action != 'rent' && params.action != 'harvest_cancel') {
                                                    var price = artifact_alt.price ? artifact_alt.price : 0;
                                                }


                                                if (prices && action != undefined && action.price_block) {
                                                    var money = prices.money ? prices.money : 0,
                                                        money_silver = prices.money_silver ? prices.money_silver : 0,
                                                        money_gold = prices.money_gold ? prices.money_gold : 0;

                                                    action_price.children[0].innerHTML = action.price_block;
                                                    action_price.children[1].innerHTML = html_money_str(1, money, money_silver, money_gold);
                                                    action_price.style.display = '';
                                                }

                                                if (description) {
                                                    action_description.innerHTML = description;
                                                    action_description.style.display = '';
                                                }

                                                var art = gebi('art');
                                                var action_ask_confirm = gebi('action_ask_confirm');

                                                if (params.action != 'rent' && params.action != 'harvest_cancel') {
                                                    if (artifact_alt.enchant_icon) {
                                                        art.innerHTML = '<img src="' + (artifact_alt.picture != undefined ? artifact_alt.picture : artifact_alt.image) + '">' + artifact_alt.enchant_icon;
                                                    } else {
                                                        art.innerHTML = '<img src="' + (artifact_alt.picture != undefined ? artifact_alt.picture : artifact_alt.image) + '">';
                                                    }
                                                } else {
                                                    gebi('popup_artifact').style.display = 'none';
                                                }

                                                var action_titl = '';
                                                try {
                                                    action_titl = action.title;
                                                } catch (e) {
                                                }
                                                action_ask_confirm.innerHTML = (params.question) ? params.question : (gameTranslate("Вы уверены, что хотите ") + action_titl + '?');
                                                action_block.innerHTML = ask_confirm_title_actions[params.action]['title_popup'] ? ask_confirm_title_actions[params.action]['title_popup'] : action_titl;
                                            }

                                            div.style.display = 'block';
                                            div.style.top = document.body.scrollTop + (document.body.clientHeight - div.offsetHeight) / 2;
                                            div.style.left = document.body.scrollLeft + (document.body.clientWidth - div.offsetWidth) / 2;

                                            if (title) ask_confirm_title.text(title);
                                            if (artifact_alt) $('#ask_confirm_type').text(artifact_alt.kind);
                                            if (artifact_alt && artifact_alt.lev) $('#ask_confirm_level').text(artifact_alt.lev.value);
                                            if (artifact_alt && artifact_alt.dur) {
                                                if (artifact_alt.flags2 && artifact_alt.flags2.crashproof) {
                                                    $('#ask_confirm_durability_amount').html('<span class="red">' + artifact_alt.flags2.crashproof + '</span>');
                                                } else {
                                                    $('#ask_confirm_durability_amount').html('<span class="red">' + artifact_alt.dur + '</span>/' + artifact_alt.dur_max);
                                                }
                                                $('#sellAskDurability').show();
                                            } else {
                                                $('#sellAskDurability').hide();
                                            }
                                            if (price) {
                                                //$('#price_container').show();
                                                $('#price').html(artifact_alt.price);
                                            }
                                            if (params.message) $('#ask_confirm_ms').html(params.message);
                                            if (artifact_color) ask_confirm_title.get(0).style.color = artifact_color;
                                            frame_content_hider.show();
                                            cart_confirm_ok.focus();
                                        }
                                    </script>
                                    <div style="display: none;" id="cart_confirm_div">
                                        <div class="popup_global_container">
                                            <div class="popup-top-left">
                                                <div class="popup-top-right">
                                                    <div class="popup-top-center">

                                                        <div class="popup_global_title" id="action_title"></div>

                                                    </div>
                                                </div>
                                                <div class="popup_global_close_btn" onclick="ask_confirm();"></div>
                                            </div>

                                            <div class="popup-left-center">
                                                <div class="popup-right-center">

                                                    <div class="popup_global_content" style="padding: 20px;">
                                                        <div id="action_ask_confirm" class="redd"
                                                             style="text-align: center;">{{ __("Вы уверены, что хотите ПРОДАТЬ?") }}
                                                        </div>
                                                        <span id="action_description"></span>
                                                        <div class="popup-artifact" id="popup_artifact">
                                                            <div class="popup-artifact__dsc">
                                                                <span id="art" class="popup-artifact__img"></span>
                                                                <div id="ask_confirm_title"
                                                                     class="popup-artifact__title popup-artifact__left"></div>
                                                                <div><img src="{{ asset('img/icon/tbl-shp_item-icon.gif') }}" width="11"
                                                                          height="10" class="tbl-shp_item-ico" alt="">
                                                                    <span id="ask_confirm_type"></span></div>
                                                                <div><img src="{{ asset('img/icon/tbl-shp_level-icon.gif') }}" width="11"
                                                                          height="10" class="tbl-shp_item-ico" alt="">
                                                                   {{ __(" Уровень ") }}<span id="ask_confirm_level"></span></div>
                                                                <div id="sellAskDurability" style="">
                                                                    {{ __("Прочность") }} <span
                                                                        id="ask_confirm_durability_amount"></span></div>
                                                                <div id="price_container" style="display: none">{{ __("Цена:") }}
                                                                    <span id="price"></span></div>
                                                            </div>
                                                        </div>
                                                        <div id="action_price" class="popup-artifact__action-price">
                                                            <b></b> <span></span></div>
                                                        <div style="clear: both; margin-top: 10px; text-align: center;">
                                                            <span id="ask_confirm_ok_container_btn"></span>
                                                            <b class="butt1 pointer"><b><input value="{{ __("Отмена") }}"
                                                                                               type="button"
                                                                                               onclick="ask_confirm();"
                                                                                               class="redd"
                                                                                               style="width: 100px;"></b></b>
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>

                                            <div class="popup-left-bottom">
                                                <div class="popup-right-bottom">
                                                    <div class="popup-bottom-center"></div>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                    <style>
                                        @media screen and (max-width: 980px) {
                                            .sumka2_aizen {
                                                zoom: 1;
                                            }
                                        }
                                    </style>
{{--                                    <img src="{{ asset('img/bg/bg_inventory.png') }}" alt="" style="display: inline;position: absolute;height: 70%;right: 20px;bottom: 5px;opacity: .4;">--}}
                                    <div class="backpack-inventory sumka2_aizen">
                                        <div class="backpack-inventory__summary">
                                            <table class="coll w100 p10h p2v brd2-all">
                                                <tbody>
                                                <tr class="bg_l">
                                                    <td nowrap=""><b>{{ __("Вместимость:") }}</b> &nbsp;<b class="redd"><span id="artifact_amount">{{ $data->getCountItems() }}</span>/<span id="artifact_amount_max">{{ $user->getBagCount() }}</span></b></td>
                                                    <td align="right" nowrap="">
                                                        <b>{{ __("Монет:") }}</b>
                                                        &nbsp;<b class="redd"><span title="{{ __("Золотой") }}"><img src="{{ asset('img/icon/m_game.gif') }}" border="0" width="11" height="11" align="absmiddle"></span>&nbsp;{{ format_money($user->money) }} </b>
                                                        &nbsp;&nbsp;&nbsp;<b class="redd"><span title="{{ __("Бриллиант") }}"><img src="{{ asset('img/icon/m_dmd.gif') }}" border="0" width="11" height="11" align="absmiddle"></span>&nbsp;{{ format_money($user->diamond) }} </b>
                                                    </td>
                                                </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div id="item_list" class="backpack_overflow lscroll">
                                            @include('backpack::partials.inventory')
                                        </div>
                                    </div>

                                    <script>
                                        var urlMODE = 'user_iframe.php?group=1&update_swf=1';
                                        var urlPUTON = 'action_run.php?code=PUT_ON&url_success=user_iframe.php%3Fgroup%3D1%26update_swf%3D1&url_error=user_iframe.php%3Fgroup%3D1%26update_swf%3D1'
                                        var urlPUTOFF = 'action_run.php?code=PUT_OFF&url_success=user_iframe.php%3Fgroup%3D1%26update_swf%3D1&url_error=user_iframe.php%3Fgroup%3D1%26update_swf%3D1'
                                        var urlDROP = 'action_run.php?code=DROP&url_success=user_iframe.php%3Fgroup%3D1%26ajax%3D1&url_error=user_iframe.php%3Fgroup%3D1'
                                        var urlSELL = 'action_run.php?code=SELL&url_success=user_iframe.php%3Fgroup%3D1%26ajax%3D1&url_error=user_iframe.php%3Fgroup%3D1'

                                        function artifactAct(obj, act, evnt) {

                                            if (typeof (iam_sorting_now) !== 'undefined' && iam_sorting_now)
                                                return false;
                                            var id = typeof (obj) == 'object' ? obj.getAttribute('aid') : obj;
                                            var artid = typeof (obj) == 'object' ? obj.getAttribute('artid') : obj;


                                            var rnd_url = '&_=' + (new Date().getTime() + Math.random());

                                            var artifact_title = '';
                                            var artifact_alt = get_art_alt('AA_' + id);

                                            if (artifact_alt) artifact_title = artifact_alt.title;

                                            var params = {
                                                title: artifact_title,
                                                artifact_id: id,
                                                action: act + "",
                                            };

                                            updateSwf({'lvl': '', 'items': ''});


                                            switch (act * 1) {
                                                case 1: // use
                                                    if (artid == 7698) {
                                                        _top().frames['main_frame'].frames['main'].location = "area_cube.php";
                                                        return;
                                                    }


                                                    showMsg('action_form.php?' + Math.random() + '&artifact_id=' + id + '&in[param_success][window_reload]=0&in[param_success][url_close]=user.php%3Fmode%3Dpersonage%26group%3D1%26update_swf%3D1');


                                                    break;
                                                case 2: // equip

                                                    slotNum = 0;
                                                    try {
                                                        slotNum = top.frames['main_frame']._slotNum;
                                                        isVariant = top.frames['main_frame']._isVariantSlot;
                                                        top.frames['main_frame']._slotNum = 0;
                                                        top.frames['main_frame']._isVariantSlot = 0;
                                                    } catch (e) {
                                                    }

                                                    if (obj.getAttribute('puton_confirm') > 0) {
                                                        top.systemConfirm('<span>' + gameTranslate("После того как предмет будет надет, он станет непередаваемым.") + '</span> <br><br>' + gameTranslate("Вы уверены?") + '', gameTranslate("Действие"), false, function () {

                                                            getUrl(urlPUTON + '&artifact_id=' + id + '&in[slot_num]=' + slotNum + '&in[variant_effect]=' + isVariant + '&ajax=1&out_ajax=1&update_swf=1', function (s, h, out) {
                                                                gebi('ajax_loader_inv').style.display = 'block';
                                                                try {
                                                                    getUrl('main_iframe.php?mode=update_swf&tar[]=inventory&tar[]=items&out_ajax=1', function (s1, h1, out1) {
                                                                        try {
                                                                            out1 = JSON.parse(out1);
                                                                            $.each(out1, function (index, out2) {
                                                                                switch (index) {
                                                                                    case 'vars':
                                                                                        $.each(out2, function (var_key, vars) {
                                                                                            swfObject(var_key, vars);
                                                                                        });
                                                                                        break;
                                                                                    case 'transfer_vars':
                                                                                        $.each(out2, function (var_key, vars) {
                                                                                            swfTransfer('small', var_key, 'from_small@' + vars);
                                                                                        });
                                                                                        break;
                                                                                }
                                                                                updateSwf({'lvl': '', 'items': ''});
                                                                            });
                                                                        } catch (e) {
                                                                            console.log(e);
                                                                        }
                                                                    });

                                                                    out = JSON.parse(out);
                                                                    if (out['status'] == 0) {
                                                                        getUrl('/user_iframe.php?group=1&only_artifacts=1', function (s, h, out) {
                                                                            gebi('item_list').innerHTML = out;
                                                                            gebi('ajax_loader_inv').style.display = 'none';
                                                                        });
                                                                    } else {
                                                                        gebi('ajax_loader_inv').style.display = 'none';
                                                                        showError((out['error'] !== undefined ? out['error'] : gameTranslate("Ошибка")));
                                                                    }
                                                                } catch (e) {
                                                                    gebi('ajax_loader_inv').style.display = 'none';
                                                                }
                                                            });
                                                        });
                                                        break;
                                                    }

                                                    getUrl(urlPUTON + '&artifact_id=' + id + '&in[slot_num]=' + slotNum + '&in[variant_effect]=' + isVariant + '&ajax=1&out_ajax=1&update_swf=1', function (s, h, out) {
                                                        gebi('ajax_loader_inv').style.display = 'block';
                                                        try {
                                                            getUrl('main_iframe.php?mode=update_swf&tar[]=inventory&tar[]=items&out_ajax=1', function (s1, h1, out1) {
                                                                try {
                                                                    out1 = JSON.parse(out1);
                                                                    $.each(out1, function (index, out2) {
                                                                        switch (index) {
                                                                            case 'vars':
                                                                                $.each(out2, function (var_key, vars) {
                                                                                    swfObject(var_key, vars);
                                                                                });
                                                                                break;
                                                                            case 'transfer_vars':
                                                                                $.each(out2, function (var_key, vars) {
                                                                                    swfTransfer('small', var_key, 'from_small@' + vars);
                                                                                });
                                                                                break;
                                                                        }
                                                                        updateSwf({'lvl': '', 'items': ''});
                                                                    });
                                                                } catch (e) {
                                                                    console.log(e);
                                                                }
                                                            });

                                                            out = JSON.parse(out);
                                                            if (out['status'] == 0) {
                                                                getUrl('/user_iframe.php?group=1&only_artifacts=1', function (s, h, out) {
                                                                    gebi('item_list').innerHTML = out;
                                                                    gebi('ajax_loader_inv').style.display = 'none';
                                                                });
                                                            } else {
                                                                gebi('ajax_loader_inv').style.display = 'none';
                                                                showError((out['error'] !== undefined ? out['error'] : gameTranslate("Ошибка")));
                                                            }
                                                        } catch (e) {
                                                            gebi('ajax_loader_inv').style.display = 'none';
                                                        }
                                                    });

                                                    break;
                                                case 3: // remove

                                                    params['action'] = "3";
                                                    if (obj.getAttribute('cnt') > 1) {
                                                        artifact_title = $('<span />').addClass('art_title').css({color: artifact_get_color(id)}).text(artifact_title).get(0).outerHTML;
                                                        artifact_title = '<br /> "' + artifact_title + '"';
                                                        params.title = artifact_title;
                                                        ask_amount(function (amount) {
                                                            ask_amount(null);
                                                            //location.href = urlDROP + '&artifact_id=' + id + '&in[amount]=' + amount + rnd_url;
                                                            getUrl(urlDROP + '&artifact_id=' + id + '&in[amount]=' + amount, function () {
                                                                getUrl('/user_iframe.php?group=1&only_artifacts=1', function (s, h, out) {
                                                                    gebi('item_list').innerHTML = out;
                                                                    gebi('ajax_loader_inv').style.display = 'none';
                                                                });
                                                            });
                                                            //getUrl(urlDROP +  '&artifact_id=' + id + '&in[amount]=' + amount + '&ajax=1' + rnd_url);
                                                        }, obj.getAttribute('cnt'), artifact_title, params.artifact_id);
                                                    } else {
                                                        ask_confirm(function () {
                                                            ask_confirm(null);
                                                            //location.href = urlDROP + '&artifact_id=' + id + '&in[amount]=1' + rnd_url;
                                                            getUrl(urlDROP + '&artifact_id=' + id + '&in[amount]=1', function () {
                                                                getUrl('/user_iframe.php?group=1&only_artifacts=1', function (s, h, out) {
                                                                    gebi('item_list').innerHTML = out;
                                                                    gebi('ajax_loader_inv').style.display = 'none';
                                                                });
                                                            });
                                                            //getUrl(urlDROP +  '&artifact_id=' + id + '&in[amount]=1' + '&ajax=1' + rnd_url);
                                                        }, params);
                                                    }
                                                    break;

                                                    if (obj.getAttribute('cnt') > 1) {
                                                        ask_amount(function (amount) {
                                                            gebi('cart_amount_div').style.display = 'none';
                                                            location.href = urlDROP + '&artifact_id=' + id + '&in[amount]=' + amount;
                                                            //getUrl(urlDROP + '&artifact_id=' + id + '&in[amount]=' + amount + '&ajax=1', function() {gebi('cart_amount_div').style.display = 'none';});
                                                        }, obj.getAttribute('cnt'))
                                                    } else {
                                                        ask_confirm(function () {
                                                            gebi('cart_amount_div').style.display = 'none';
                                                            location.href = urlDROP + '&artifact_id=' + id + '&in[amount]=1';
                                                            //getUrl(urlDROP + '&artifact_id=' + id + '&in[amount]=1' + '&ajax=1', function() {gebi('cart_confirm_div').style.display = 'none';});
                                                        })
                                                    }
                                                    break;
                                                case 4: // put off
                                                    //location.href = urlPUTOFF + '&artifact_id=' + id

                                                    getUrl(urlPUTOFF + '&artifact_id=' + id + '&ajax=1&out_ajax=1&update_swf=1', function (s, h, out) {
                                                        gebi('ajax_loader_inv').style.display = 'block';
                                                        try {
                                                            getUrl('main_iframe.php?mode=update_swf&tar[]=inventory&tar[]=items&out_ajax=1', function (s1, h1, out1) {
                                                                try {
                                                                    out1 = JSON.parse(out1);
                                                                    $.each(out1, function (index, out2) {
                                                                        switch (index) {
                                                                            case 'vars':
                                                                                $.each(out2, function (var_key, vars) {
                                                                                    swfObject(var_key, vars);
                                                                                });
                                                                                break;
                                                                            case 'transfer_vars':
                                                                                $.each(out2, function (var_key, vars) {
                                                                                    swfTransfer('small', var_key, 'from_small@' + vars);
                                                                                });
                                                                                break;
                                                                        }
                                                                    });
                                                                } catch (e) {
                                                                    console.log(e);
                                                                }
                                                            });

                                                            out = JSON.parse(out);
                                                            if (out['status'] == 0) {
                                                                getUrl('/user_iframe.php?group=1&only_artifacts=1', function (s, h, out) {
                                                                    gebi('item_list').innerHTML = out;
                                                                    gebi('ajax_loader_inv').style.display = 'none';
                                                                });
                                                            } else {
                                                                gebi('ajax_loader_inv').style.display = 'none';
                                                                showError((out['error'] !== undefined ? out['error'] : gameTranslate("Ошибка")));
                                                            }
                                                        } catch (e) {
                                                            gebi('ajax_loader_inv').style.display = 'none';
                                                        }
                                                    });
                                                    //getUrl(urlPUTOFF + '&artifact_id=' + id + '&ajax=1');
                                                    break;
                                                case 5:
                                                    if (obj.getAttribute('gift') != null) break;
                                                    params.prices = artifact_calc_sell_price(obj);
                                                    params['action'] = "5";
                                                    var cnt = parseInt(obj.getAttribute('cnt'));
                                                    if (cnt == 0) {
                                                        ask_confirm(function () {
                                                            ask_confirm(null);
                                                            //getUrl(urlSELL +  '&artifact_id=' + id + '&in[amount]=1' + '&ajax=1' + rnd_url);
                                                            location.href = urlSELL + '&artifact_id=' + id + '&in[amount]=1' + rnd_url;
                                                        }, params);
                                                    } else {
                                                        // stack
                                                        artifact_title = $('<span />').addClass('art_title').css({color: artifact_get_color(id)}).text(artifact_title).get(0).outerHTML;
                                                        artifact_title = '"' + artifact_title + '"';
                                                        params.title = artifact_title;
                                                        ask_amount_sell(function (amount) {
                                                            ask_amount_sell(null);
                                                            location.href = urlSELL + '&artifact_id=' + id + '&in[amount]=' + amount + rnd_url;
                                                            //getUrl(urlSELL +  '&artifact_id=' + id + '&in[amount]=' + amount + '&ajax=1' + rnd_url);
                                                        }, cnt, params);
                                                    }
                                                    break;
                                                case 'sell': //sell
                                                    gebi('sell_cost').value = obj.getAttribute('psell');
                                                    gebi('sell_cnt').value = obj.getAttribute('cnt');
                                                    recalculate_sell_price();
                                                    if (obj.getAttribute('cnt') > 1) {
                                                        ask_amount_sell(function (amount) {
                                                            gebi('cart_amount_sell_div').style.display = 'none';
                                                            location.href = urlSELL + '&artifact_id=' + id + '&in[amount]=' + amount;
                                                        }, obj.getAttribute('cnt'))
                                                    } else {
                                                        ask_amount_sell(function () {
                                                            gebi('cart_amount_sell_div').style.display = 'none';
                                                            location.href = urlSELL + '&artifact_id=' + id + '&in[amount]=1';
                                                        })
                                                    }
                                                    break;
                                            }
                                        }
                                    </script>
                                </td>
                            </tr>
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
        try { window.parent.reloadEquip(); } catch(e) {}
        try { window.top.sendToFrame('character-frame', @json($hpMp)); } catch(e) {}
    @endif

</script>

<script>
    window.addEventListener('message', function(e) {
        if (!e.data || !e.data.backpack_update) return;

        const { item_id, count, removed } = e.data.backpack_update;

        // Ищем td с data-id совпадающим с item_id
        const td = document.querySelector('td[data-id="' + item_id + '"]');
        if (!td) return;

        if (removed) {
            // Удаляем родительский <li>
            const li = td.closest('li.item');
            if (li) li.remove();
        } else {
            // Обновляем или скрываем .bpdig
            let bpdig = td.querySelector('.bpdig');
            if (count > 1) {
                if (!bpdig) {
                    bpdig = document.createElement('div');
                    bpdig.className = 'bpdig';
                    td.appendChild(bpdig);
                }
                bpdig.textContent = count;
            } else if (bpdig) {
                bpdig.remove();
            }
        }
    });
</script>

<!-- Context Menu -->
<div id="drop-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.55); z-index:9990;"></div>

<div id="item-ctx-menu" style="display:none; position:fixed; z-index:9999; background:#f5e9d0; border:2px solid #CEBBAA; border-radius:4px; box-shadow:2px 2px 6px rgba(0,0,0,0.35); min-width:130px; font-family:Tahoma; font-size:11px; overflow:hidden;">
    <div class="ctx-item" id="ctx-info"    onclick="ctxAction('info')">{{ __("Информация") }}</div>
    <div class="ctx-item" id="ctx-equip"   onclick="ctxAction('equip')">{{ __("Надеть") }}</div>
    <div class="ctx-item" id="ctx-unequip" onclick="ctxAction('unequip')">{{ __("Снять") }}</div>
    <div class="ctx-item" id="ctx-use"     onclick="ctxAction('use')">{{ __("Использовать") }}</div>
    <a class="ctx-item" id="ctx-container" href="{{ url('/items/container') }}" style="display: none;" onclick="return openItemContainer(this);">{{ __('item-container.open') }}</a>
    <div class="ctx-item" id="ctx-fill-quiver" onclick="ctxAction('fill-quiver')">{{ __("Пополнить колчан") }}</div>
    <div class="ctx-item" id="ctx-gift"    onclick="ctxAction('gift')">🎁 {{ __('gift.give') }}</div>
    <div class="ctx-item" id="ctx-treasure" onclick="ctxAction('treasure')">{{ __('treasure.check') }}</div>
    <div class="ctx-item" id="ctx-treasure-assemble" onclick="ctxAction('treasure-assemble')">{{ __('treasure.assemble') }}</div>
    <div class="ctx-item" id="ctx-learn"   onclick="ctxAction('learn')">{{ __("Изучить") }}</div>
    <div class="ctx-item" id="ctx-chat" onclick="ctxAction('chat')">{{ __("Отправить в чат") }}</div>
    <div class="ctx-item ctx-danger" id="ctx-drop" onclick="ctxAction('drop')">{{ __("Выкинуть") }}</div>
</div>
<form id="gift-dialog" class="backpack-drop-dialog gift-dialog" role="dialog" aria-modal="true" aria-labelledby="gift-dialog-title"
      onsubmit="sendGift(event)" autocomplete="off" style="display:none; position:fixed; z-index:9999; top:50%; left:50%; transform:translate(-50%,-50%);">
    <div class="popup_global_container">
        <div class="popup-top-left">
            <div class="popup-top-right">
                <div class="popup-top-center">
                    <div class="popup_global_title" id="gift-dialog-title">{{ __('gift.give') }}</div>
                </div>
            </div>
            <div class="popup_global_close_btn" onclick="closeGiftDialog();"></div>
        </div>
        <div class="popup-left-center">
            <div class="popup-right-center">
                <div class="popup_global_content">
                    <div class="popup-artifact">
                        <div class="popup-artifact__dsc">
                            <span class="popup-artifact__img gift-dialog__img"><img id="gift-dialog-image" src="" alt=""></span>
                            <div id="gift-dialog-name" class="popup-artifact__title popup-artifact__left gift-dialog__name"></div>
                        </div>
                    </div>
                    <div class="gift-dialog__field">
                        <label for="gift-recipient"><b>{{ __('gift.recipient') }}</b></label>
                        <input id="gift-recipient" class="gift-dialog__input" name="recipient" type="text" maxlength="64" required>
                    </div>
                    <div class="gift-dialog__field">
                        <label for="gift-message"><b>{{ __('gift.message') }}</b> <span id="gift-message-count" class="gift-dialog__count">0/150</span></label>
                        <textarea id="gift-message" class="gift-dialog__input" name="message" maxlength="150" rows="3" placeholder="{{ __('gift.message_placeholder') }}"></textarea>
                    </div>
                    <label class="gift-dialog__anonymous">
                        <input id="gift-anonymous" name="anonymous" type="checkbox" value="1">
                        <span>{{ __('gift.anonymous') }}<small>{{ __('gift.anonymous_hint') }}</small></span>
                    </label>
                    <div id="gift-dialog-error" class="redd gift-dialog__error" role="alert" style="display:none;"></div>
                    <div class="backpack-drop-dialog__actions">
                        <b class="butt1 pointer"><b><input id="gift-dialog-submit" value="{{ __('gift.send') }}" type="submit" style="width: 100px;" class="redd"></b></b>
                        <b class="butt1 pointer"><b><input value="{{ __('gift.cancel') }}" type="button" onclick="closeGiftDialog();" style="width: 100px;" class="redd"></b></b>
                    </div>
                </div>
            </div>
        </div>
        <div class="popup-left-bottom">
            <div class="popup-right-bottom">
                <div class="popup-bottom-center"></div>
            </div>
        </div>
    </div>
</form>
<div id="debuff-target-dialog" style="display:none; position:fixed; z-index:10000; top:50%; left:50%; transform:translate(-50%,-50%); width:260px; padding:14px; background:#f5e9d0; border:2px solid #9d3829; border-radius:4px; box-shadow:2px 2px 12px rgba(0,0,0,.5); font:12px Tahoma; color:#461c0b;">
    <div style="font-weight:bold;margin-bottom:10px">{{ __("Выберите цель для дебаффа") }}</div>
    <select id="debuff-target-select" style="width:100%;margin-bottom:10px"></select>
    <div style="text-align:right"><button type="button" onclick="closeDebuffTargetDialog()">{{ __("Отмена") }}</button> <button type="button" onclick="confirmDebuffTarget()">{{ __("Применить") }}</button></div>
</div>
<style>
    #cart_amount_div.backpack-drop-dialog { width: 380px; max-width: calc(100vw - 20px); }
    .backpack-drop-dialog .popup_global_content { padding: 16px 20px !important; }
    .backpack-drop-dialog #ask_amount_title { margin: 0 0 16px; line-height: 1.5; }
    .backpack-drop-dialog .popup-artifact { margin: 0 0 16px; }
    .backpack-drop-dialog .popup-artifact__dsc { display: flex; align-items: center; justify-content: center; gap: 14px; }
    .backpack-drop-dialog #art_amount { position: static; float: none; display: block; flex: 0 0 60px; width: 60px; height: 60px; margin: 0; }
    .backpack-drop-dialog #art_amount img { display: block; width: 60px; height: 60px; object-fit: contain; }
    .backpack-drop-dialog #ask_confirm_title_amount { position: static; float: none; width: auto; min-width: 0; margin: 0; padding: 0; font-weight: bold; line-height: 1.5; overflow-wrap: anywhere; text-align: left; }
    .backpack-drop-dialog #drop-qty-row { padding: 0 !important; margin: 0 0 16px; }
    .backpack-drop-dialog #drop-qty-row .cart-amount-sell-price > div { display: flex; align-items: center; justify-content: center; flex-wrap: nowrap; gap: 8px; white-space: nowrap; }
    .backpack-drop-dialog #drop-qty-row .cart-amount-sell-price > div > * { flex: 0 0 auto; }
    .backpack-drop-dialog #drop-qty-row .cart-amount-input-cont { float: none; margin: 0 10px; height: 23px; line-height: 23px; vertical-align: middle; }
    .backpack-drop-dialog #drop-qty-row .b-input, .backpack-drop-dialog #drop-qty-row .b-input__inner { vertical-align: top; }
    .backpack-drop-dialog #cart_amount { box-sizing: content-box; width: 34px; margin: 0; }
    .backpack-drop-dialog__total { display: inline-block; white-space: nowrap; }
    .backpack-drop-dialog #cart_amount_all { width: 60px !important; }
    .backpack-drop-dialog__actions { display: flex; align-items: center; justify-content: center; flex-wrap: nowrap; gap: 12px; clear: both; }
    .backpack-drop-dialog__actions > span { display: inline-flex; width: auto; flex: 0 0 auto; }
    .backpack-drop-dialog__actions > .butt1 { flex: 0 0 auto; }
    #gift-dialog.gift-dialog { width: 380px; max-width: calc(100vw - 20px); }
    .gift-dialog .gift-dialog__img { position: static; float: none; display: block; flex: 0 0 60px; width: 60px; height: 60px; margin: 0; }
    .gift-dialog .gift-dialog__img img { display: block; width: 60px; height: 60px; object-fit: contain; }
    .gift-dialog .gift-dialog__name { position: static; float: none; width: auto; min-width: 0; margin: 0; padding: 0; font-weight: bold; line-height: 1.5; overflow-wrap: anywhere; text-align: left; }
    .gift-dialog__field { margin: 0 0 10px; text-align: left; }
    .gift-dialog__field label { display: block; margin-bottom: 4px; }
    .gift-dialog__count { float: right; color: #927660; font-weight: normal; }
    .gift-dialog__input { box-sizing: border-box; display: block; width: 100%; padding: 4px 6px; border: 1px solid #baa276; border-radius: 4px; outline-color: #9c6c3b;
        color: #6c382c; background: #f9e4ab; box-shadow: inset 0 1px 4px rgba(106, 74, 33, .22); font: 12px Tahoma, Arial, sans-serif; }
    textarea.gift-dialog__input { resize: vertical; min-height: 54px; }
    .gift-dialog__anonymous { display: flex; align-items: flex-start; gap: 6px; margin: 0 0 14px; text-align: left; cursor: pointer; }
    .gift-dialog__anonymous { align-items: center; }
    .gift-dialog__anonymous input { flex: 0 0 24px; width: 24px; height: 23px; margin: 0; border: 0; appearance: none; -webkit-appearance: none; cursor: pointer;
        background: url({{ asset('main/images/gui/gui-checkbox.png') }}) no-repeat 0 -23px; }
    .gift-dialog__anonymous input:checked { background-position: 0 0; }
    .gift-dialog__anonymous input:focus-visible { outline: 1px solid #9c6c3b; border-radius: 4px; }
    .gift-dialog__anonymous small { display: block; color: #927660; font-size: 10px; }
    .gift-dialog__error { margin: 0 0 12px; text-align: center; }
    .ctx-item { padding: 6px 14px; cursor: pointer; color: #461c0b; border-bottom: 1px solid #e0ccb0; }
    a.ctx-item { text-decoration: none; }
    .ctx-item:last-child { border-bottom: none; }
    .ctx-item:hover { background: #e8c06a; }
    .ctx-danger { color: #a00; }
    .ctx-danger:hover { background: #f5c0b0; }
</style>
<script>
    function gebi(id) {
        return document.getElementById(id);
    }

    var frame_content_hider = {
        show: function() { gebi('drop-overlay').style.display = 'block'; },
        hide: function() { gebi('drop-overlay').style.display = 'none'; }
    };

    function closeDropPopup() {
        gebi('cart_amount_div').style.display = 'none';
        frame_content_hider.hide();
    }

    var _ctxItemId    = null;
    var _ctxItemShareId = null;
    var _ctxItemType  = null;
    var _ctxItemCount = 1;
    var _ctxItemName  = '';
    var _ctxItemImage = '';
    var _ctxBackpackId = null;
    var _ctxItemDroppable = false;
    var _teleportUseKeyItemIds = @json($teleportUseKeyItemIds ?? []);
    var _droppableItemIds = @json($droppableItemIds ?? []);
    var _debuffTargetItemIds = @json($debuffTargetItemIds ?? []);
    var _renameItemIds = @json($renameItemIds ?? []);
    var _changeRaceItemIds = @json($changeRaceItemIds ?? []);
    var _bulkUseItemIds = @json($bulkUseItemIds ?? []);
    var _changeAvatarItemIds = @json($changeAvatarItemIds ?? []);
    var _learnableRecipeItemIds = @json($learnableRecipeItemIds ?? []);
    var _lockedChestItemIds = @json($lockedChestItemIds ?? []);
    var _debuffTargets = @json($debuffTargets ?? []);
    var _debuffItemId = null;

    function showCtxMenu(el, event) {
        event.stopPropagation();
        // скрываем тултип и блокируем mousemove пока меню открыто
        try { showItemInfo(el, event, 0); } catch(e) {}
        document.onmousemove = function(){};
        _ctxItemId    = el.getAttribute('data-id');
        _ctxItemShareId = el.getAttribute('data-sid');
        _ctxItemType  = el.getAttribute('data-type');
        _ctxItemCount = parseInt(el.getAttribute('data-count')) || 1;
        _ctxItemName  = el.getAttribute('data-name') || '';
        _ctxItemImage = el.getAttribute('data-image') || '';
        _ctxBackpackId = (el.closest('li[data-backpack-id]') || {}).getAttribute?.('data-backpack-id') || null;
        _ctxItemDroppable = _droppableItemIds.indexOf(parseInt(_ctxItemId, 10)) !== -1;
        var type     = _ctxItemType;
        var equipped = el.getAttribute('data-equipped') === '1';
        // Артефакт-талисман (медальон и т.п., см. share_items.count_use === 0) надевается,
        // а не расходуется — в отличие от артефактов-расходников вроде Сферы возрождения.
        var wearable = el.getAttribute('data-wearable') === '1';

        var equippable = ['tool','weapon','shield','armor','helmet','shoulder','forearm','legging','chain_armor','cloak','shoes','gloves','belt','bag','ring','earring','necklace','quiver'].indexOf(type) !== -1
            || wearable;
        // is_use — фолбэк для предметов с инстант-эффектом, чей тип не входит
        // в этот список (например misc): см. share_items.is_use.
        // Квестовые — только с is_use (цель квеста «использовать предмет»).
        // Подарок не «используется», а дарится (пункт «Подарить», модуль Gift).
        var usable     = (['potion','eat','scroll','artifact','chest'].indexOf(type) !== -1
            || el.getAttribute('data-is-use') === '1')
            && !wearable;
        var isBook     = type === 'book';
        var isRecipe   = type === 'recipe';
        var isLearnableRecipe = isRecipe && _learnableRecipeItemIds.indexOf(parseInt(_ctxItemId, 10)) !== -1;
        if (type === 'key') {
            usable = _teleportUseKeyItemIds.indexOf(parseInt(_ctxItemId, 10)) !== -1;
        }

        document.getElementById('ctx-equip').style.display   = (equippable && !equipped) ? '' : 'none';
        document.getElementById('ctx-unequip').style.display = equipped ? '' : 'none';
        document.getElementById('ctx-use').style.display     = usable   ? '' : 'none';
        var containerLink = document.getElementById('ctx-container');
        containerLink.style.display = type === 'container' ? 'block' : 'none';
        if (type === 'container') containerLink.href = @js(url('/items/container')) + '/' + _ctxItemId;
        document.getElementById('ctx-fill-quiver').style.display = type === 'arrow' ? '' : 'none';
        document.getElementById('ctx-use').textContent = type === 'chest'
            ? @json(__('Открыть'))
            : @json(__('Использовать'));
        document.getElementById('ctx-treasure').style.display = type === 'treasure_map' ? '' : 'none';
        document.getElementById('ctx-treasure-assemble').style.display = type === 'treasure_map_fragment' ? '' : 'none';
        document.getElementById('ctx-learn').style.display   = (isBook || isLearnableRecipe) ? '' : 'none';
        document.getElementById('ctx-drop').style.display    = _ctxItemDroppable ? '' : 'none';
        document.getElementById('ctx-gift').style.display    = (type === 'gift' && _ctxBackpackId) ? '' : 'none';

        var menu = document.getElementById('item-ctx-menu');
        menu.style.display = 'block';

        var x = event.clientX, y = event.clientY;
        menu.style.left = x + 'px';
        menu.style.top  = y + 'px';

        // keep inside viewport
        var rect = menu.getBoundingClientRect();
        if (rect.right  > window.innerWidth)  menu.style.left = (x - rect.width)  + 'px';
        if (rect.bottom > window.innerHeight) menu.style.top  = (y - rect.height) + 'px';
    }

    // Контейнер открывается в модальном окне главной страницы; без неё (отдельное окно) — обычный переход.
    function openItemContainer(link) {
        document.getElementById('item-ctx-menu').style.display = 'none';
        try {
            window.top.openItemContainerModal(link.href + (link.href.indexOf('?') === -1 ? '?' : '&') + 'modal=1');
            return false;
        } catch (e) {
            return true;
        }
    }

    function ctxAction(action) {
        var id = _ctxItemId;
        document.getElementById('item-ctx-menu').style.display = 'none';
        var base = '{{ url("/items") }}';
        switch (action) {
            case 'treasure':
            case 'treasure-assemble':
                fetch(action === 'treasure' ? @json(url('/treasure/maps')) + '/' + id + '/check' : @json(url('/treasure/fragments')) + '/' + id + '/assemble', {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                }).then(async response => {
                    const data = await response.json();
                    window.top.showErrorIframe?.(data.message || @json(__('treasure.unavailable')));
                    if (data.ok) window.location.reload();
                }).catch(() => window.top.showErrorIframe?.(@json(__('treasure.network_error'))));
                break;
            case 'info':    itemTooltipOpenInfo(id, null, null, null); break;
            case 'equip':   GameActionRequest.submit(base + '/put-on/' + id); break;
            case 'unequip': GameActionRequest.submit(base + '/put-off/' + id); break;
            case 'use':
                if (_ctxItemType === 'chest') {
                    if (_lockedChestItemIds.indexOf(parseInt(id, 10)) !== -1) {
                        try {
                            window.top.openLockpickingModal(base + '/lockpick/' + id + '?modal=1');
                        } catch (error) {
                            window.location.href = base + '/lockpick/' + id;
                        }
                    } else {
                        submitItemPost(base + '/open-chest/' + id);
                    }
                } else if (_debuffTargetItemIds.indexOf(parseInt(id, 10)) !== -1) {
                    openDebuffTargetDialog(id);
                } else if (_renameItemIds.indexOf(parseInt(id, 10)) !== -1) {
                    window.top.openRenameModal?.(id);
                } else if (_changeRaceItemIds.indexOf(parseInt(id, 10)) !== -1) {
                    window.top.openRaceChangeModal?.(id);
                } else if (_changeAvatarItemIds.indexOf(parseInt(id, 10)) !== -1) {
                    window.top.openAvatarChangeModal?.(id);
                } else if (_bulkUseItemIds.indexOf(parseInt(id, 10)) !== -1) {
                    showBulkUseDialog(id);
                } else {
                    useItemAjax(id);
                }
                break;
            case 'fill-quiver':
                fillQuiverAjax(id);
                break;
            case 'learn':
                learnItemAjax(_ctxItemShareId, id, _ctxItemType);
                break;
            case 'gift':
                openGiftDialog(_ctxBackpackId, _ctxItemName, _ctxItemImage);
                break;
            case 'drop':
                if (_ctxItemDroppable) {
                    showDropDialog(id, _ctxItemCount);
                }
                break;
            case 'chat':
                try {
                    var chatFrame   = window.top.document.getElementById('chat-frame');
                    var bottomFrame = chatFrame.contentDocument.getElementById('bottom-frame');
                    bottomFrame.contentWindow.postMessage({ type: 'insertItem', code: '[[item_' + id + ']] ' }, '*');
                } catch(e) {}
                break;
        }
    }

    function submitItemPost(url) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = url;

        var csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = '{{ csrf_token() }}';
        form.appendChild(csrf);

        document.body.appendChild(form);
        form.submit();
    }

    var _giftBackpackId = null;

    function openGiftDialog(backpackId, name, image) {
        if (!backpackId) return;
        _giftBackpackId = backpackId;
        document.getElementById('gift-dialog-name').textContent = name;
        document.getElementById('gift-dialog-image').src = image || '';
        document.getElementById('gift-dialog-image').alt = name;
        document.getElementById('gift-recipient').value = '';
        document.getElementById('gift-message').value = '';
        document.getElementById('gift-message-count').textContent = '0/150';
        document.getElementById('gift-anonymous').checked = false;
        document.getElementById('gift-dialog-error').style.display = 'none';
        frame_content_hider.show();
        document.getElementById('gift-dialog').style.display = 'block';
        document.getElementById('gift-recipient').focus();
    }

    function closeGiftDialog() {
        _giftBackpackId = null;
        document.getElementById('gift-dialog').style.display = 'none';
        frame_content_hider.hide();
    }

    document.getElementById('gift-message')?.addEventListener('input', function () {
        document.getElementById('gift-message-count').textContent = this.value.length + '/150';
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && document.getElementById('gift-dialog').style.display === 'block') closeGiftDialog();
    });

    function sendGift(event) {
        event.preventDefault();
        if (!_giftBackpackId) return;
        var submit = document.getElementById('gift-dialog-submit');
        var errorBox = document.getElementById('gift-dialog-error');
        submit.disabled = true;
        errorBox.style.display = 'none';
        fetch(@json(route('gifts.send')), {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({
                backpack_id: Number(_giftBackpackId),
                recipient: document.getElementById('gift-recipient').value,
                message: document.getElementById('gift-message').value,
                anonymous: document.getElementById('gift-anonymous').checked,
            }),
        }).then(async function (response) {
            var data = {};
            try { data = await response.json(); } catch (e) {}
            if (response.ok && data.ok) {
                closeGiftDialog();
                try { window.top.showErrorIframe?.(data.message); } catch (e) {}
                window.location.reload();
                return;
            }
            var firstError = data.errors ? Object.values(data.errors)[0][0] : null;
            errorBox.textContent = data.message && !data.errors ? data.message : (firstError || @json(__('gift.error')));
            errorBox.style.display = 'block';
        }).catch(function () {
            errorBox.textContent = @json(__('gift.error'));
            errorBox.style.display = 'block';
        }).finally(function () { submit.disabled = false; });
    }

    function openDebuffTargetDialog(itemId) {
        if (!_debuffTargets.length) {
            try { window.top.showErrorIframe(gameTranslate("В этой локации нет другого активного игрока.")); } catch(e) {}
            return;
        }
        _debuffItemId = itemId;
        var select = document.getElementById('debuff-target-select');
        select.innerHTML = '';
        _debuffTargets.forEach(function(target) {
            var option = document.createElement('option');
            option.value = target.id;
            option.textContent = target.name;
            select.appendChild(option);
        });
        document.getElementById('debuff-target-dialog').style.display = 'block';
    }

    function closeDebuffTargetDialog() {
        _debuffItemId = null;
        document.getElementById('debuff-target-dialog').style.display = 'none';
    }

    function confirmDebuffTarget() {
        var targetId = document.getElementById('debuff-target-select').value;
        var itemId = _debuffItemId;
        closeDebuffTargetDialog();
        if (itemId && targetId) useItemAjax(itemId, targetId);
    }

    function fillQuiverAjax(itemId) {
        fetch(@json(route('items.fill_quiver', ['id' => '__ID__'])).replace('__ID__', itemId), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
            },
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.ok) {
                try { window.top.showErrorIframe(data.message || gameTranslate("Ошибка")); } catch(e) { alert(data.message || gameTranslate("Ошибка")); }
                return;
            }
            try { window.top.openGameMessageModal({ title: @json(__('Колчан')), message: data.message }); } catch(e) {}
            // Тултип надетого колчана живёт во фрейме экипировки (window.itemTooltip) —
            // подменяем его данные, не перезагружая манекен.
            try {
                var equipWindow = window.parent.document.getElementById('equip-frame').contentWindow;
                if (data.quiver_item_id && data.quiver_tooltip && equipWindow.itemTooltip) {
                    equipWindow.itemTooltip[data.quiver_item_id] = data.quiver_tooltip;
                }
                // Блок тултипа кэширует последний показанный предмет по data-id — сбрасываем.
                var tooltipBox = window.top.document.getElementById('artifact_alt');
                if (tooltipBox) tooltipBox.removeAttribute('data-id');
            } catch(e) {}
            window.location.reload();
        })
        .catch(function() {
            try { window.top.showErrorIframe(gameTranslate("Ошибка")); } catch(e) {}
        });
    }

    // Использование нескольких штук сразу (Eternum): то же окно количества, что и выброс.
    function showBulkUseDialog(itemId) {
        var td = document.querySelector('td[data-id="' + itemId + '"]');
        var count = td ? (parseInt(td.getAttribute('data-count'), 10) || 1) : 1;
        if (count <= 1) {
            useItemAjax(itemId, null, 1);
            return;
        }

        gebi('action_title_amount').innerHTML = gameTranslate("Использование предмета");
        gebi('ask_amount_title').innerHTML    = gameTranslate("Сколько штук использовать?");
        gebi('art_amount').innerHTML          = _ctxItemImage ? '<img src="' + _ctxItemImage + '" style="width:60px;height:60px;">' : '';
        gebi('ask_confirm_title_amount').innerHTML = _ctxItemName;

        gebi('drop-qty-row').style.display = '';
        var input = gebi('cart_amount');
        input.value = 1;
        input.setAttribute('data-min-value', 1);
        input.setAttribute('data-max-value', count);
        input.parentNode.querySelector('.arrow.left').classList.add('left-disabled');
        input.parentNode.querySelector('.arrow.right').classList.remove('right-disabled');
        gebi('cart_amount_cnt').textContent = count;
        gebi('cart_amount_all').onclick = function () {
            gebi('cart_amount').value = count;
            counter_controller.change(gebi('cart_amount'));
        };
        gebi('ask_confirm_ok_container').innerHTML =
            '<b class="butt1 pointer"><b><input value="' + gameTranslate("Использовать") + '" type="button" onclick="doBulkUse(' + itemId + ', ' + count + ')" style="width: 100px;" class="grnn"></b></b>';

        var div = gebi('cart_amount_div');
        div.style.display = 'block';
        div.style.top  = Math.max(0, (window.innerHeight - div.offsetHeight) / 2) + 'px';
        div.style.left = Math.max(0, (window.innerWidth  - div.offsetWidth)  / 2) + 'px';
        frame_content_hider.show();
    }

    function doBulkUse(itemId, max) {
        var qty = Math.max(1, Math.min(max, parseInt(gebi('cart_amount').value, 10) || 1));
        gebi('cart_amount_div').style.display = 'none';
        frame_content_hider.hide();
        useItemAjax(itemId, null, qty);
    }

    function useItemAjax(itemId, targetPlayerId, quantity) {
        fetch('{{ route('items.use', ['id' => '__ID__']) }}'.replace('__ID__', itemId), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: (targetPlayerId || quantity)
                ? JSON.stringify(Object.assign({}, targetPlayerId ? { target_player_id: targetPlayerId } : {}, quantity ? { quantity: quantity } : {}))
                : null,
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.status !== 'success') {
                try { window.top.showErrorIframe(data.message || gameTranslate("Ошибка")); } catch(e) { alert(data.message || gameTranslate("Ошибка")); }
                return;
            }

            // Обновляем счётчик или удаляем предмет из рюкзака
            var td = document.querySelector('td[data-id="' + itemId + '"]');
            if (td) {
                if (data.removed) {
                    var li = td.closest('li.item');
                    if (li) li.remove();
                } else {
                    var bpdig = td.querySelector('.bpdig');
                    if (data.count > 1) {
                        if (!bpdig) {
                            bpdig = document.createElement('div');
                            bpdig.className = 'bpdig';
                            td.appendChild(bpdig);
                        }
                        bpdig.textContent = data.count;
                    } else if (bpdig) {
                        bpdig.remove();
                    }
                    td.setAttribute('data-count', data.count);
                }
            }

            if (data.message) {
                try { window.top.openGameMessageModal({ title: gameTranslate("Предмет использован"), message: data.message }); } catch(e) {}
            }

            if (data.teleport_url) {
                try { window.top.toLocation(data.teleport_url); } catch(e) { window.top.location.href = data.teleport_url; }
                return;
            }

            // Предмет открывает страницу игры (например, статус премиума после «Сферы премиума»).
            if (data.open_url) {
                try { window.top.toLocation(data.open_url); } catch(e) { window.location.href = data.open_url; }
                return;
            }

            // Механизм / свиток улучшения выдали новые предметы — перерисовываем рюкзак.
            if (data.reload_backpack) {
                window.location.reload();
                return;
            }

            // Отправляем HP/MP/опыт в character-frame
            var hpMp = {
                hp: { current: data.hp_now, max: data.hp_max },
                mp: { current: data.mp_now, max: data.mp_max },
            };
            if (data.experience !== undefined) hpMp.experience = data.experience;
            if (data.lvl !== undefined) hpMp.lvl = data.lvl;
            if (data.diamond !== undefined) hpMp.diamond = data.diamond;
            try { window.top.sendToFrame('character-frame', hpMp); } catch(e) {}
            if (data.blessings && data.blessings.length) {
                try { window.top.sendToFrame('character-frame', { appliedEffects: data.blessings }); } catch(e) {}
            }
            if (data.removed_effects && data.removed_effects.length) {
                try { window.top.sendToFrame('character-frame', { removedEffects: data.removed_effects }); } catch(e) {}
            }
            try { window.top.refreshHotbar(); } catch(e) {}
        })
        .catch(function() {
            try { window.top.showErrorIframe(gameTranslate("Ошибка использования предмета")); } catch(e) {}
        });
    }

    function learnItemAjax(shareItemId, itemId, itemType) {
        var learnUrl = itemType === 'recipe'
            ? '{{ route('profession.recipe.learn', ['item' => '__ID__']) }}'
            : '{{ route('magic_skill.learn', ['item' => '__ID__']) }}';

        fetch(learnUrl.replace('__ID__', shareItemId), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
            },
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.ok) {
                try { window.top.showErrorIframe(data.message || gameTranslate("Ошибка")); } catch(e) { alert(data.message || gameTranslate("Ошибка")); }
                return;
            }

            try { window.top.showErrorIframe(data.message); } catch(e) {}

            // Книга расходуется по одной штуке — обновляем счётчик или удаляем ячейку.
            var td = document.querySelector('td[data-id="' + itemId + '"]');
            if (td) {
                var count = (parseInt(td.getAttribute('data-count')) || 1) - 1;
                if (count <= 0) {
                    var li = td.closest('li.item');
                    if (li) li.remove();
                } else {
                    var bpdig = td.querySelector('.bpdig');
                    if (bpdig) {
                        bpdig.textContent = count;
                    }
                    td.setAttribute('data-count', count);
                }
            }
        })
        .catch(function() {
            try { window.top.showErrorIframe(gameTranslate("Ошибка изучения")); } catch(e) {}
        });
    }

    function showDropDialog(itemId, count) {
        var base = '{{ url("/items") }}';
        gebi('action_title_amount').innerHTML = gameTranslate("Выброс предмета");
        gebi('ask_amount_title').innerHTML    = gameTranslate("Вы уверены, что хотите выбросить предмет?");
        gebi('art_amount').innerHTML          = _ctxItemImage ? '<img src="' + _ctxItemImage + '" style="width:60px;height:60px;">' : '';
        gebi('ask_confirm_title_amount').innerHTML = _ctxItemName;

        var qtyRow = gebi('drop-qty-row');
        if (count > 1) {
            qtyRow.style.display = '';
            var input = gebi('cart_amount');
            input.value = 1;
            input.setAttribute('data-min-value', 1);
            input.setAttribute('data-max-value', count);
            input.parentNode.querySelector('.arrow.left').classList.add('left-disabled');
            input.parentNode.querySelector('.arrow.right').classList.remove('right-disabled');
            gebi('cart_amount_cnt').textContent = count;
            gebi('cart_amount_all').onclick = function () {
                gebi('cart_amount').value = count;
                counter_controller.change(gebi('cart_amount'));
            };
            gebi('ask_confirm_ok_container').innerHTML =
                '<b class="butt1 pointer"><b><input value="' + gameTranslate("Выбросить") + '" type="button" onclick="doDropItem(' + itemId + ', \'' + base + '\')" style="width: 100px;" class="redd"></b></b>';
        } else {
            qtyRow.style.display = 'none';
            gebi('ask_confirm_ok_container').innerHTML =
                '<b class="butt1 pointer"><b><input value="' + gameTranslate("Выбросить") + '" type="button" onclick="doDropItem(' + itemId + ', \'' + base + '\', 1)" style="width: 100px;" class="redd"></b></b>';
        }

        var div = gebi('cart_amount_div');
        div.style.display = 'block';
        div.style.top  = Math.max(0, (window.innerHeight - div.offsetHeight) / 2) + 'px';
        div.style.left = Math.max(0, (window.innerWidth  - div.offsetWidth)  / 2) + 'px';
        frame_content_hider.show();
    }

    function doDropItem(itemId, base, quantity) {
        var qty = quantity || parseInt(gebi('cart_amount').value, 10) || 1;
        return dropBackpackItem(itemId, base + '/drop/' + itemId, qty,
            document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
    }

    document.addEventListener('click', function () {
        document.getElementById('item-ctx-menu').style.display = 'none';
    });
</script>

<script src="{{ asset('js/backpack-drop.js') }}?v={{ filemtime(public_path('js/backpack-drop.js')) }}"></script>

<script>
    function initBackpackSortable(root) {
        (root || document).querySelectorAll('.backpack_list').forEach(function (list) {
            Sortable.create(list, {
                animation: 150,
                ghostClass: 'sortable-ghost',
                onEnd: function () {
                    var ids = Array.from(list.querySelectorAll('[data-backpack-id]'))
                        .map(function (el) { return el.getAttribute('data-backpack-id'); });

                    fetch('{{ route('backpack.order') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        },
                        body: JSON.stringify({ ids: ids })
                    });
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () { initBackpackSortable(document); });

    /**
     * Точечное обновление рюкзака без перезагрузки страницы (например, после операции в контейнере):
     * подменяем список предметов, счётчик вместимости, данные тултипов и списки id для контекстного меню.
     * Возвращает false, если обновить не удалось — тогда вызывающий может перезагрузить страницу.
     */
    window.refreshBackpackItems = async function () {
        try {
            var response = await fetch(window.location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!response.ok) return false;
            var doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            var freshList = doc.getElementById('item_list');
            var list = document.getElementById('item_list');
            if (!freshList || !list) return false;

            var scrollTop = list.scrollTop;
            list.innerHTML = freshList.innerHTML;
            list.scrollTop = scrollTop;
            initBackpackSortable(list);

            var amount = doc.getElementById('artifact_amount');
            if (amount) document.getElementById('artifact_amount').textContent = amount.textContent;

            doc.querySelectorAll('script:not([src])').forEach(function (node) {
                var text = node.textContent;
                // Данные тултипов новых/убранных предметов.
                if (text.trim().indexOf('window.itemTooltip') === 0) {
                    var script = document.createElement('script');
                    script.textContent = text;
                    document.head.appendChild(script);
                    script.remove();
                }
                // Списки id для контекстного меню (_droppableItemIds и т. п.) — только данные, без повторного запуска кода.
                text.replace(/var (_[A-Za-z]+) = (\[[^\n]*?\]|\{[^\n]*?\});/g, function (match, name, json) {
                    try { window[name] = JSON.parse(json); } catch (e) {}
                    return match;
                });
            });

            document.getElementById('item-ctx-menu').style.display = 'none';
            return true;
        } catch (error) {
            return false;
        }
    };
</script>

</body>
</html>
