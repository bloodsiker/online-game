<!doctype html>
<html class="fixed" lang="ru">
<head>
    <meta charset="UTF-8">
    @php
        $pageTitle = preg_replace(
            '/\s+/u',
            ' ',
            trim(html_entity_decode(strip_tags($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
        ) ?? '';
        $adminNavigation = app(\App\Support\AdminNavigation::class);
    @endphp

    <title>{{ $pageTitle !== '' ? $pageTitle . ' · ' : '' }}Админка</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('admin/vendor/bootstrap/css/bootstrap.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/vendor/animate/animate.compat.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/vendor/font-awesome/css/all.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/vendor/boxicons/css/boxicons.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/vendor/magnific-popup/magnific-popup.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/vendor/bootstrap-datepicker/css/bootstrap-datepicker3.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/vendor/select2/css/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/vendor/select2-bootstrap-theme/select2-bootstrap.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/vendor/pnotify/pnotify.custom.css') }}" />

    <link rel="stylesheet" href="{{ asset('admin/css/theme.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/css/skins/default.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/css/custom.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/css/admin-ui.css') }}?v={{ @filemtime(public_path('admin/css/admin-ui.css')) }}" />
    <style>
        .admin-floating-save {
            position: fixed;
            z-index: 1100;
            right: 24px;
            top: 50%;
            transform: translateY(-50%);
            display: inline-flex;
            align-items: center;
            padding: 11px;
            border: 1px solid #2f7e2f;
            border-radius: 4px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.3);
        }

        .admin-floating-save[hidden] {
            display: none;
        }

        @media (max-width: 767px) {
            .admin-floating-save {
                right: 12px;
            }
        }
    </style>

    @stack('styles')

    <script src="{{ asset('admin/vendor/modernizr/modernizr.js') }}"></script>
</head>
<body>
<section class="body">

    @include('admin.layout.header')

    <div class="inner-wrapper">

        @include('admin.layout.menu')

        <section role="main" class="content-body">
            <header class="page-header">
                <h2>{{ $pageTitle }}</h2>
                @include('admin.layout.breadcrumbs', ['pageTitle' => $pageTitle])
            </header>

            @yield('body')

        </section>
    </div>
</section>

<div class="adm-palette" id="adm-palette" hidden>
    <div class="adm-palette__backdrop" data-adm-palette-close></div>
    <div class="adm-palette__dialog" role="dialog" aria-modal="true" aria-label="Быстрый переход">
        <label class="adm-palette__search">
            <i class="bx bx-search" aria-hidden="true"></i>
            <input type="text" id="adm-palette-input" placeholder="Раздел или действие: «монстры», «создать предмет»…" autocomplete="off" spellcheck="false">
            <kbd class="adm-kbd">Esc</kbd>
        </label>
        <ul class="adm-palette__list" id="adm-palette-list" role="listbox"></ul>
        <div class="adm-palette__footer">
            <span><kbd class="adm-kbd">↑</kbd><kbd class="adm-kbd">↓</kbd> выбор</span>
            <span><kbd class="adm-kbd">Enter</kbd> открыть</span>
            <span><kbd class="adm-kbd">Ctrl</kbd>+<kbd class="adm-kbd">Enter</kbd> в новой вкладке</span>
        </div>
    </div>
</div>
@if(Route::has('logout'))
    <form method="POST" action="{{ route('logout') }}" id="adm-logout-form" hidden>@csrf</form>
@endif
<script type="application/json" id="adm-palette-data">@json($adminNavigation->searchEntries(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)</script>

<button type="button" class="adm-to-top" id="adm-to-top" aria-label="Наверх" title="Наверх" hidden>
    <i class="bx bx-up-arrow-alt" aria-hidden="true"></i>
</button>

<button id="admin-floating-save" type="button" class="btn btn-success admin-floating-save" aria-label="Сохранить" title="Сохранить" hidden>
    <i class="fas fa-save" aria-hidden="true"></i>
</button>

<script src="{{ asset('admin/vendor/jquery/jquery.js') }}"></script>
<script src="{{ asset('admin/vendor/jquery-browser-mobile/jquery.browser.mobile.js') }}"></script>
<script src="{{ asset('admin/vendor/popper/umd/popper.min.js') }}"></script>
<script src="{{ asset('admin/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('admin/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js') }}"></script>
<script src="{{ asset('admin/vendor/common/common.js') }}"></script>
<script src="{{ asset('admin/vendor/nanoscroller/nanoscroller.js') }}"></script>
<script src="{{ asset('admin/vendor/magnific-popup/jquery.magnific-popup.js') }}"></script>
<script src="{{ asset('admin/vendor/jquery-placeholder/jquery.placeholder.js') }}"></script>
<script src="{{ asset('admin/vendor/pnotify/pnotify.custom.js') }}"></script>
<script src="{{ asset('admin/vendor/select2/js/select2.js') }}"></script>

<script src="{{ asset('admin/js/theme.js') }}"></script>
<script src="{{ asset('admin/js/custom.js') }}"></script>
<script src="{{ asset('admin/js/theme.init.js') }}"></script>
<script src="{{ asset('admin/js/modals.js') }}"></script>
<script src="{{ asset('admin/js/admin-ui.js') }}?v={{ @filemtime(public_path('admin/js/admin-ui.js')) }}"></script>

<script>
    function initializeFloatingSave() {
        const floatingSave = document.getElementById('admin-floating-save');
        if (!floatingSave || floatingSave.dataset.initialized === 'true') return;

        const designatedForm = document.querySelector('.content-body form[data-floating-save-form]');
        const submitButtons = designatedForm
            ? designatedForm.querySelectorAll('button, input[type="submit"]')
            : document.querySelectorAll('.content-body form button, .content-body form input[type="submit"]');
        const submitButton = Array.from(submitButtons)
            .find(function (button) {
                const label = button.tagName === 'INPUT' ? button.value : button.textContent;

                return (!designatedForm || button.form === designatedForm)
                    && button.type !== 'button'
                    && !button.disabled
                    && /^(сохранить|создать)(?:\s|$)/i.test(label.trim());
            });

        if (!submitButton) return;

        floatingSave.dataset.initialized = 'true';
        floatingSave.hidden = false;
        floatingSave.addEventListener('click', function () {
            const form = submitButton.form;
            if (!form) return;

            form.requestSubmit(submitButton);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeFloatingSave);
    } else {
        initializeFloatingSave();
    }
    window.addEventListener('load', initializeFloatingSave);
</script>

@stack('footer_scripts')

@if(session('success'))
<script>
    $(function() {
        new PNotify({ title: 'Успешно', text: @json(session('success')), type: 'success', styling: 'bootstrap3', buttons: { closer: true, sticker: false } });
    });
</script>
@endif
@if(session('error'))
<script>
    $(function() {
        new PNotify({ title: 'Ошибка', text: @json(session('error')), type: 'error', styling: 'bootstrap3', buttons: { closer: true, sticker: false } });
    });
</script>
@endif

</body>
</html>
