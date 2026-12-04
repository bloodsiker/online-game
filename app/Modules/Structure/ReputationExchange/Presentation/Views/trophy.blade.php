<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.image-tabs-fix')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page->reputationName }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <script src="{{ asset('js/game-action-request.js') }}?v={{ filemtime(public_path('js/game-action-request.js')) }}"></script>
    @vite('resources/js/trophy-exchange/app.js')
    <style>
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
        .study-modal { width: 340px; max-width: calc(100% - 24px); margin: auto; padding: 0; border: 0; background: transparent; }
        .study-modal::backdrop { background: rgba(24,18,12,.58); }
        .study-modal__body { width: 100%; }
        button.popup_global_close_btn { border: 0; padding: 0; background-color: transparent; cursor: pointer; }
        .study-modal :is(button, input):focus-visible { outline: 2px solid #7d390e; outline-offset: 2px; }
        .study-modal__content { padding: 12px 18px 8px; color: #5c351d; text-align: center; }
        .study-modal__item { position: relative; width: 72px; height: 71px; margin: 4px auto 10px; background: url('{{ asset('main/images/user-reward-frame.png') }}') no-repeat; }
        .study-modal__item img { position: absolute; top: 5px; left: 6px; width: 60px; height: 60px; }
        .study-modal__message { margin: 6px 0; font-weight: bold; line-height: 14px; color: #247327; }
        .study-modal__actions { display: flex; justify-content: center; margin-top: 10px; min-height: 38px; }
        html, body { min-height: 100%; margin: 0; font-family: Tahoma, Arial, sans-serif; font-size: 11px; color: #000; }
        table.coll { border-collapse: collapse; border-spacing: 0; }
        .tbl-usi_bg { background: url('/img/bg/tbl-usi_bg.gif') repeat; }
        .brd2-all { border: 1px solid #db9f73; }
        .bg_l { background-image: url('/img/bg/info/bg_l.gif'); }
        .p10h, .p10h td { padding-left: 10px; padding-right: 10px; }
        .p2v, .p2v td { padding-top: 2px; padding-bottom: 2px; }
        .pointer, .pointer input { cursor: pointer; }
        .redd, .redd * { color: #ba0000 !important; }
        .btn_1 { color: #461c0b !important; text-decoration: none; font-weight: 700; font-size: 11px; }
        .btn_2 { color: #ffe9ba !important; text-decoration: none; font-weight: 700; font-size: 11px; }

        .knowledge-summary { margin-bottom: 10px; }
        .knowledge-tab-current, .knowledge-tab-exit { padding: 0 2px 4px; white-space: nowrap; }
        .knowledge-tab-current { background: url('/img/bg/btn/btn-cent2.gif') center top repeat-x; }
        .knowledge-tab-exit { background: url('/img/bg/btn/btn-cent1.gif') center top repeat-x; }
        .knowledge-body { padding: 8px 10px; text-align: center; }
        .knowledge-hint { margin: 0 0 10px; color: #49382d; text-align: center; }
        .upgrade-icon { display: inline-block; width: 60px; height: 60px; padding: 5px 6px 6px; background: url('/main/images/user-reward-frame.png') no-repeat; cursor: pointer; }
        .upgrade-icon img { width: 60px; height: 60px; object-fit: contain; }
        .req-ok { color: #247327 !important; font-weight: bold; }
        .req-fail { color: #a02020 !important; font-weight: bold; }
        .butt1.pointer.disabled { cursor: default; opacity: .5; }
        .butt1.pointer.disabled input { cursor: default; }
        .message { display: inline-block; margin: 0 0 8px; padding: 4px 8px; border: 1px solid #247327; color: #247327; font-weight: bold; }
        .message.fail { border-color: #8d2616; color: #8d2616; }
        .empty-list { padding: 25px; color: #49382d; font-size: 12px; text-align: center; }
        .knowledge-message { min-height: 32px; }

        .knowledge-container { width: 100%; table-layout: fixed; border-spacing: 0; }
        .knowledge-container .common-inner-block-tl { background: url('/main/images/common-inner-block-tl.png') no-repeat; }
        .knowledge-container .common-inner-block-tr { background: url('/main/images/common-inner-block-tr.png') no-repeat; }
        .knowledge-container .common-inner-block-bl { background: url('/main/images/common-inner-block-bl.png') no-repeat; }
        .knowledge-container .common-inner-block-br { background: url('/main/images/common-inner-block-br.png') no-repeat; }
        .knowledge-container .common-inner-block-t { background: url('/main/images/common-inner-block-t.png') repeat-x; }
        .knowledge-container .common-inner-block-b { background: url('/main/images/common-inner-block-b.png') repeat-x; }
        .knowledge-container .common-inner-block-l { background: url('/main/images/common-inner-block-l.png') repeat-y; }
        .knowledge-container .common-inner-block-r { background: url('/main/images/common-inner-block-r.png') repeat-y; }
        .knowledge-container .common-inner-block-bg { background: url('/img/bg/bg_l.gif') repeat; padding: 3px; vertical-align: top; }

        .knowledge-card { width: 100%; table-layout: fixed; border-spacing: 0; margin-bottom: 12px; }
        .knowledge-card .gp-frame-tl, .knowledge-card .gp-frame-tr, .knowledge-card .gp-frame-bl, .knowledge-card .gp-frame-br { background: url('/img/bg/common-corners.png') no-repeat; font-size: 0; line-height: 0; }
        .knowledge-card .gp-frame-t, .knowledge-card .gp-frame-b { background: url('/img/bg/common-tb.png') repeat-x; font-size: 0; line-height: 0; }
        .knowledge-card .gp-frame-l, .knowledge-card .gp-frame-r { background: url('/img/bg/common-lr.png') repeat-y; font-size: 0; line-height: 0; }
        .knowledge-card .gp-frame-tl, .knowledge-card .gp-frame-t, .knowledge-card .gp-frame-l { background-position: 0 0; }
        .knowledge-card .gp-frame-tr, .knowledge-card .gp-frame-r { background-position: 100% 0; }
        .knowledge-card .gp-frame-bl, .knowledge-card .gp-frame-b { background-position: 0 100%; }
        .knowledge-card .gp-frame-br { background-position: 100% 100%; }
        .knowledge-card .gp-frame-bg { background: url('/img/bg/common-bg.png') repeat; padding: 10px; }

        .knowledge-card__title { margin: 0 0 14px; font-size: 13px; font-weight: bold; text-align: center; }
        .knowledge-card__row { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: center; gap: 10px; }
        .knowledge-card__operand { flex: 0 0 80px; width: 80px; min-height: 80px; text-align: center; }
        .knowledge-card__count { display: block; margin-top: 4px; font-weight: bold; white-space: nowrap; }
        .knowledge-card__symbol { flex: 0 0 auto; align-self: flex-start; display: flex; align-items: center; height: 71px; color: #8d2616; font-size: 25px; font-weight: bold; }
        .knowledge-card__text { flex: 1 1 170px; min-width: 150px; max-width: 400px; text-align: left; color: #553e20; line-height: 16px; }
        .knowledge-card__text b { color: #49382d; }
        .knowledge-card__desc { margin-top: 4px; color: #6b513a; font-style: italic; }
        .knowledge-card__reqs { flex: 0 0 165px; width: 165px; padding: 5px; box-sizing: border-box; text-align: left; background: url('/img/bg/tbl-usi_bg.gif') repeat; border: 2px solid #e3b360; border-radius: 5px; line-height: 16px; }
        .knowledge-card__reqs-title { color: #553e20; font-weight: bold; text-align: center; }
        .knowledge-card__req { display: flex; justify-content: space-between; gap: 6px; }
        .knowledge-card__action { flex: 0 0 auto; min-width: 120px; min-height: 80px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; text-align: center; }
        .knowledge-section { margin: 4px 0 10px; color: #8d2616; font-size: 12px; font-weight: bold; text-align: center; }
        .shop-amount { float: none; display: inline-block; margin: 0 10px; height: 23px; line-height: 23px; white-space: nowrap; vertical-align: middle; }
        .shop-amount .arrow { top: 2px; padding: 0; border: 0; }
        .shop-amount input[type=text] { box-sizing: content-box; width: 31px; height: 21px; padding: 0; margin: 0; text-align: center; }
        .shop-amount .b-input, .shop-amount .b-input__inner { display: inline-block; }
    </style>
</head>
<body>
<div id="trophy-exchange-app"></div>
<script id="trophy-exchange-data" type="application/json">{!! \Illuminate\Support\Js::encode([
    'page' => $page,
    'infoBaseUrl' => $infoBaseUrl,
    'initialMessage' => $initialMessage,
    'urls' => [
        'index' => url()->current(),
        'apply' => $actionUrl,
        'exit' => route('location'),
    ],
    'labels' => [
        'tab' => __('Обмен трофеев'),
        'exit' => __('Выход'),
        'reputation' => __('Репутация'),
        'bonus' => __('Бонус'),
        'hint' => __('Сдайте охотнику части поверженных боссов и получите награду: :reward. С каждым новым рангом репутации он платит больше.', ['reward' => ':reward']),
        'section' => __('Трофеи боссов'),
        'trophy' => __('Трофей'),
        'per_one' => __('Награда за 1 шт.'),
        'grows' => __('Количество растёт вместе с рангом вашей репутации.'),
        'give' => __('Сдать'),
        'none' => __('Нет в рюкзаке'),
        'empty' => __('Охотник пока не принимает трофеи.'),
        'quantity' => __('Количество'),
        'decrease' => __('Уменьшить кол-во'),
        'increase' => __('Увеличить кол-во'),
        'error' => __('Не удалось выполнить обмен.'),
        'modal_title' => __('Обмен завершён'),
        'received' => __('Получено'),
        'close' => __('Закрыть'),
    ],
]) !!}</script>
<div id="artifact_alt" style="width: 300px; display: none; position: fixed; z-index: 10000001; left: 0; top: 0"></div>
{!! $itemTooltipScript !!}
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
</body>
</html>
