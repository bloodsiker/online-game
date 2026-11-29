<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $container->getName() }}</title>
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/item_tooltip.css') }}">
    @include('auth::session-guard')
    <style>
        .item-container { max-width: 920px; margin: 12px auto; padding: 0 8px; color: #482314; font: 12px Tahoma, sans-serif; }
        .item-container__summary { width: 100%; margin: 8px 0 14px; border: 0; border-spacing: 0; }
        .item-container__summary-content { padding: 7px 10px; color: #5d3b28; text-align: center; }
        .common-inset-tl { background: url({{ asset('main/images/common-inset-tl.png') }}) no-repeat; }
        .common-inset-tr { background: url({{ asset('main/images/common-inset-tr.png') }}) no-repeat; }
        .common-inset-bl { background: url({{ asset('main/images/common-inset-bl.png') }}) no-repeat; }
        .common-inset-br { background: url({{ asset('main/images/common-inset-br.png') }}) no-repeat; }
        .common-inset-t { background: url({{ asset('main/images/common-inset-t.png') }}) repeat-x; }
        .common-inset-b { background: url({{ asset('main/images/common-inset-b.png') }}) repeat-x; }
        .common-inset-l { background: url({{ asset('main/images/common-inset-l.png') }}) repeat-y; }
        .common-inset-r { background: url({{ asset('main/images/common-inset-r.png') }}) repeat-y; }
        .common-inset-bg { background: #ffffd6; }
        .item-container__summary-content h1 { margin: 0 0 4px; font-size: 16px; }
        .item-container__summary-content p { margin: 4px 0 0; }
        .item-container__panels { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; align-items: start; }
        @media (max-width: 560px) { .item-container__panels { grid-template-columns: minmax(0, 1fr); } }
        .item-container__panel { min-width: 0; }
        .item-container__panel-frame { width: 100%; border: 0; border-spacing: 0; table-layout: fixed; }
        .item-container__panel-content { padding: 4px 6px; }
        .item-container__panel h2 { margin: 0 0 8px; color: #762911; font-size: 13px; text-align: center; }
        .item-container__list { margin: 0; padding: 0; list-style: none; }
        .item-container__item { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 7px 0; border-top: 1px solid #e3cfa8; }
        .item-container__picture { display: grid; place-items: center; flex: 0 0 47px; height: 47px; background: url('{{ asset('main/images/user-reward-frame.png') }}') center / 100% 100% no-repeat; }
        .item-container__picture img { width: 39px; height: 39px; object-fit: contain; }
        .item-container__name { flex: 1 1 100px; font-weight: bold; overflow-wrap: anywhere; }
        .item-container__actions { display: flex; gap: 4px; align-items: center; margin: 0; }
        .item-container__actions .cart-amount-input-cont { margin: 0 12px; height: 23px; line-height: 23px; }
        .item-container__actions .cart-amount-input-cont input[type=text] { box-sizing: content-box; width: 34px; margin: 0; }
        .item-container__actions .cart-amount-input-cont .b-input, .item-container__actions .cart-amount-input-cont .b-input__inner { display: block; }
        .item-container__actions .cart-amount-input-cont input[type=text] { display: block; height: 23px; padding: 0; text-align: center; }
        .item-container__actions button, .item-container__actions .butt2 { cursor: pointer; }
        .item-container__actions button:disabled { cursor: wait; }
        .item-container__status { min-height: 18px; margin: 0 0 8px; padding: 0 2px; font-weight: bold; opacity: 0; transition: opacity .35s ease; }
        .item-container__status.is-visible { opacity: 1; }
        .item-container__status.grnn { color: #2a7a2a; }
        .item-container__status.redd { color: #a4150c; }
    </style>
</head>
<body>
<main class="item-container" id="item-container-root" data-modal="{{ ($modal ?? false) ? '1' : '0' }}">
    @unless($modal ?? false)
        <a href="{{ route('backpack.bag', ['group' => 'main']) }}">« {{ __('item-container.back') }}</a>
    @endunless

    <x-game.inset-frame class="item-container__summary">
        <div class="item-container__summary-content">
            <h1>{{ $container->getName() }}</h1>
            <p><strong>{{ __('item-container.capacity', ['used' => $entries->count(), 'total' => $container->itemInfo->container_capacity]) }}</strong></p>
            <p>{{ __('item-container.allowed', ['types' => collect($container->itemInfo->container_allowed_types)->map(fn ($type) => \App\Modules\Share\Domain\Enums\ShareItemType::tryFrom($type)?->label())->filter()->implode(', ')]) }}</p>
        </div>
    </x-game.inset-frame>

    @php
        $flash = session('container_status') ?: $errors->first();
    @endphp
    <p id="item-container-msg" class="item-container__status {{ $errors->any() ? 'redd' : 'grnn' }}@if($flash) is-visible @endif" role="{{ $errors->any() ? 'alert' : 'status' }}" aria-live="polite">{{ $flash }}</p>

    <div class="item-container__panels">
        @foreach([
            ['heading' => 'contents', 'rows' => $entries, 'action' => 'withdraw', 'empty' => 'empty'],
            ['heading' => 'backpack', 'rows' => $candidates, 'action' => 'deposit', 'empty' => $container->expires_at ? 'temporary_container' : 'no_candidates'],
        ] as $panel)
            <section class="item-container__panel" aria-labelledby="container-{{ $panel['heading'] }}">
                <x-game.inset-frame class="item-container__panel-frame">
                    <div class="item-container__panel-content">
                        <h2 id="container-{{ $panel['heading'] }}">{{ __('item-container.'.$panel['heading']) }}</h2>
                        <ul class="item-container__list">
                            @forelse($panel['rows'] as $row)
                                @php
                                    $item = $row->item;
                                    $itemName = $item->getNameWithTreasureTerritory();
                                    $isDeposit = $panel['action'] === 'deposit';
                                    $actionUrl = $isDeposit
                                        ? route('items.container.deposit', $container->id)
                                        : route('items.container.withdraw', ['id' => $container->id, 'itemId' => $item->id]);
                                @endphp
                                <li class="item-container__item">
                                    <a class="item-container__picture" href="{{ route('items.info', $item->id) }}" target="_blank" rel="noopener" data-id="{{ $item->id }}"
                                       onmouseover="showItemInfo(this,event,2)" onmouseout="showItemInfo(this,event,0)">
                                        <img src="{{ $item->itemInfo->image }}" alt="{{ $itemName }}">
                                    </a>
                                    <span class="item-container__name">{{ $itemName }}@if($row->count > 1) ×{{ $row->count }}@endif</span>
                                    <form class="item-container__actions" action="{{ $actionUrl }}" method="post">
                                        @csrf
                                        @if($isDeposit)
                                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                                        @endif
                                        @if($row->count > 1)
                                            <span class="cart-amount-input-cont" data-qty data-max="{{ $row->count }}">
                                                <span class="b-input">
                                                    <span class="b-input__inner">
                                                        <span class="arrow left" data-qty-step="-1" title="{{ __('item-container.decrease') }}"></span>
                                                        <span class="arrow right-disabled" data-qty-step="1" title="{{ __('item-container.increase') }}"></span>
                                                        <input type="text" name="quantity" value="{{ $row->count }}" class="cart_amount_sell_input" inputmode="numeric" required
                                                               aria-label="{{ __('item-container.quantity', ['name' => $itemName]) }}">
                                                    </span>
                                                </span>
                                            </span>
                                        @else
                                            <input type="hidden" name="quantity" value="1">
                                        @endif
                                        <b class="butt2 pointer"><b><button class="butt2" type="submit">{{ __('item-container.'.$panel['action']) }}</button></b></b>
                                    </form>
                                </li>
                            @empty
                                <li>{{ __('item-container.'.$panel['empty']) }}</li>
                            @endforelse
                        </ul>
                    </div>
                </x-game.inset-frame>
            </section>
        @endforeach
    </div>
</main>
{!! $itemTooltipScript !!}
<script src="{{ asset('js/item_tooltip.js') }}?v={{ filemtime(public_path('js/item_tooltip.js')) }}"></script>
@if(session('hotbar_refresh'))
    <script>window.top.refreshHotbar?.();</script>
@endif
<script>
(function () {
    // Скрипт подключается один раз: повторный запуск добавил бы второй обработчик и дубль запроса.
    if (window.__itemContainerBound) return;
    window.__itemContainerBound = true;
    // Положить/достать без перезагрузки: POST через fetch, затем обновляем список этой же страницей.
    var root = function () { return document.getElementById('item-container-root'); };
    var isModal = root().dataset.modal === '1';
    var token = document.querySelector('input[name="_token"]')?.value;

    function notifyParent() {
        if (!isModal) return;
        try {
            var height = Math.ceil(root().getBoundingClientRect().height) + 24;
            window.parent.resizeItemContainerModal?.(height);
        } catch (e) {}
    }

    var hideTimer = null;

    function showMessage(text, isError) {
        var node = document.getElementById('item-container-msg');
        node.className = 'item-container__status ' + (isError ? 'redd' : 'grnn');
        node.setAttribute('role', isError ? 'alert' : 'status');
        node.textContent = text;
        // Следующий кадр: переход прозрачности срабатывает и при повторных сообщениях.
        requestAnimationFrame(function () { node.classList.add('is-visible'); });
        clearTimeout(hideTimer);
        hideTimer = setTimeout(function () { node.classList.remove('is-visible'); }, isError ? 5000 : 2500);
    }

    async function refreshList() {
        var url = new URL(window.location.href);
        var response = await fetch(url.toString(), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        var doc = new DOMParser().parseFromString(await response.text(), 'text/html');
        var fresh = doc.getElementById('item-container-root');
        if (fresh) {
            // Сохраняем сообщение: подменяем только заголовок со вместимостью и панели.
            root().querySelector('.item-container__summary-content').innerHTML = fresh.querySelector('.item-container__summary-content').innerHTML;
            root().querySelector('.item-container__panels').innerHTML = fresh.querySelector('.item-container__panels').innerHTML;
            // Данные тултипов: у вынутых/положенных предметов набор меняется.
            doc.querySelectorAll('script:not([src])').forEach(function (node) {
                if (node.textContent.trim().indexOf('window.itemTooltip') !== 0) return;
                var script = document.createElement('script');
                script.textContent = node.textContent;
                document.head.appendChild(script);
                script.remove();
            });
        }
    }

    function setContainerQty(box, value) {
        var max = parseInt(box.dataset.max, 10) || 1;
        var parsed = parseInt(value, 10);
        var amount = Math.min(Math.max(1, Number.isNaN(parsed) ? 1 : parsed), max);
        box.querySelector('input').value = amount;
        box.querySelector('[data-qty-step="-1"]').className = 'arrow ' + (amount <= 1 ? 'left-disabled' : 'left');
        box.querySelector('[data-qty-step="1"]').className = 'arrow ' + (amount >= max ? 'right-disabled' : 'right');
    }

    if (!window.__itemContainerQtyBound) {
        window.__itemContainerQtyBound = true;
        document.addEventListener('click', function (event) {
            var arrow = event.target.closest('[data-qty-step]');
            if (!arrow) return;
            var box = arrow.closest('[data-qty]');
            setContainerQty(box, (parseInt(box.querySelector('input').value, 10) || 1) + parseInt(arrow.dataset.qtyStep, 10));
        });
        document.addEventListener('input', function (event) {
            var box = event.target.closest('[data-qty]');
            if (box && event.target.value !== '') setContainerQty(box, event.target.value);
        });
        document.addEventListener('focusout', function (event) {
            var box = event.target.closest('[data-qty]');
            if (box) setContainerQty(box, event.target.value);
        });
    }

    document.addEventListener('submit', async function (event) {
        var form = event.target.closest('.item-container__actions');
        if (!form) return;
        event.preventDefault();
        var button = form.querySelector('button');
        if (button) button.disabled = true;
        try {
            var response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token },
                body: new FormData(form),
            });
            var data = await response.json().catch(function () { return {}; });
            if (!response.ok) {
                var errors = data.errors ? Object.values(data.errors).flat() : [];
                showMessage(errors[0] || data.message || 'Error', true);
                return;
            }
            await refreshList();
            showMessage(data.message, false);
            if (data.hotbar_refresh) window.top.refreshHotbar?.();
            // Рюкзак перерисовываем, чтобы карты сразу исчезли/появились там.
            try { window.top.refreshGameFrameAfterContainer?.(); } catch (e) {}
        } catch (error) {
            showMessage(@json(__('item-container.network_error')), true);
        } finally {
            notifyParent();
        }
    });

    window.addEventListener('load', notifyParent);
})();
</script>
</body>
</html>
