{{-- Пункты меню задаются в config/admin_navigation.php --}}
<aside id="sidebar-left" class="sidebar-left adm-sidebar">

    <div class="sidebar-header adm-sidebar__header">
        <label class="adm-nav-search">
            <i class="bx bx-search" aria-hidden="true"></i>
            <input type="search" id="adm-nav-filter" placeholder="Фильтр меню" autocomplete="off" aria-label="Фильтр меню">
        </label>
        <div class="sidebar-toggle d-none d-md-block" data-toggle-class="sidebar-left-collapsed" data-target="html" data-fire-event="sidebar-left-toggle" title="Свернуть меню">
            <i class="bx bx-chevrons-left" aria-label="Свернуть меню"></i>
        </div>
    </div>

    <div class="nano">
        <div class="nano-content">
            <nav id="menu" class="nav-main adm-nav" role="navigation">
                @foreach($adminNavigation->groups() as $group)
                    <div class="adm-nav-group" data-nav-group>
                        <div class="adm-nav-group__title">{{ $group['label'] }}</div>
                        <ul class="nav nav-main">
                            @foreach($group['items'] as $item)
                                @php $searchText = mb_strtolower($item['label'] . ' ' . $item['keywords'] . ' ' . implode(' ', array_column($item['children'], 'label'))); @endphp
                                @if($item['children'] !== [])
                                    <li class="nav-parent {{ $item['active'] ? 'nav-active nav-expanded' : '' }}" data-nav-item data-search="{{ $searchText }}">
                                        <a class="nav-link" href="#">
                                            <i class="bx {{ $item['icon'] }}" aria-hidden="true"></i>
                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                        <ul class="nav nav-children">
                                            @foreach($item['children'] as $child)
                                                <li class="{{ $child['active'] ? 'nav-active' : '' }}">
                                                    <a class="nav-link" href="{{ $child['url'] }}">{{ $child['label'] }}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </li>
                                @else
                                    <li class="{{ $item['active'] ? 'nav-active' : '' }}" data-nav-item data-search="{{ $searchText }}">
                                        <a class="nav-link" href="{{ $item['url'] }}" title="{{ $item['label'] }}">
                                            <i class="bx {{ $item['icon'] }}" aria-hidden="true"></i>
                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endforeach
                <div class="adm-nav-empty" id="adm-nav-empty" hidden>Ничего не найдено</div>
            </nav>
        </div>

        <script>
            // Сохраняем позицию прокрутки меню между страницами
            try {
                var sidebarLeft = document.querySelector('#sidebar-left .nano-content');
                var savedPosition = localStorage.getItem('sidebar-left-position');
                if (savedPosition !== null) {
                    sidebarLeft.scrollTop = savedPosition;
                } else {
                    var activeItem = sidebarLeft.querySelector('li.nav-active');
                    if (activeItem) activeItem.scrollIntoView({ block: 'center' });
                }
            } catch (e) {}
        </script>
    </div>

</aside>
