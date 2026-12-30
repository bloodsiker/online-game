@php
    $adminUser = auth()->user();
    $adminName = (string) ($adminUser?->name ?? 'Администратор');
    $adminInitial = mb_strtoupper(mb_substr($adminName, 0, 1));
@endphp
<header class="header adm-header">
    <div class="logo-container">
        <a href="{{ route('admin.dashboard') }}" class="logo adm-logo" title="Вечность — админка">
            <img src="{{ asset('img/logo/Logoo330.webp') }}" width="120" height="40" alt="Вечность" />
            <span class="adm-logo__badge">admin</span>
        </a>

        <div class="d-md-none toggle-sidebar-left" data-toggle-class="sidebar-left-opened" data-target="html" data-fire-event="sidebar-left-opened">
            <i class="bx bx-menu" aria-label="Открыть меню"></i>
        </div>
    </div>

    <div class="header-right adm-header__right">
        <button type="button" class="adm-search-trigger" data-adm-palette-open aria-label="Быстрый поиск по разделам">
            <i class="bx bx-search" aria-hidden="true"></i>
            <span class="adm-search-trigger__text">Перейти к разделу…</span>
            <kbd class="adm-kbd">Ctrl K</kbd>
        </button>

        @if(Route::has('game'))
            <a href="{{ route('game') }}" class="adm-header-link" title="Открыть игру">
                <i class="bx bx-joystick" aria-hidden="true"></i>
                <span>В игру</span>
            </a>
        @endif

        <div id="userbox" class="userbox adm-userbox">
            <a href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="adm-avatar" aria-hidden="true">{{ $adminInitial }}</span>
                <span class="profile-info">
                    <span class="name">{{ $adminName }}</span>
                    <span class="role">Администратор</span>
                </span>
                <i class="bx bx-chevron-down adm-userbox__caret" aria-hidden="true"></i>
            </a>

            <div class="dropdown-menu dropdown-menu-end">
                <ul class="list-unstyled mb-0">
                    @if($adminUser?->email)
                        <li class="adm-userbox__email">{{ $adminUser->email }}</li>
                        <li class="divider"></li>
                    @endif
                    @if(Route::has('game'))
                        <li><a role="menuitem" href="{{ route('game') }}"><i class="bx bx-joystick"></i> В игру</a></li>
                    @endif
                    @if(Route::has('logout'))
                        <li>
                            {{-- Сама форма — в конце base.blade.php, чтобы не быть первой <form> на странице --}}
                            <button type="submit" form="adm-logout-form" role="menuitem" class="adm-userbox__logout"><i class="bx bx-log-out"></i> Выйти</button>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
</header>
