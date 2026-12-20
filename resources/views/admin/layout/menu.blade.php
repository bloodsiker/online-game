<aside id="sidebar-left" class="sidebar-left">

    <div class="sidebar-header">
        <div class="sidebar-title">
            Navigation
        </div>
        <div class="sidebar-toggle d-none d-md-block" data-toggle-class="sidebar-left-collapsed" data-target="html" data-fire-event="sidebar-left-toggle">
            <i class="fas fa-bars" aria-label="Toggle sidebar"></i>
        </div>
    </div>

    <div class="nano">
        <div class="nano-content">
            <nav id="menu" class="nav-main" role="navigation">

                <ul class="nav nav-main">
                    <li class="{{ request()->routeIs('admin.treasure_maps.*') ? 'nav-active' : '' }}"><a class="nav-link" href="{{ route('admin.treasure_maps.index') }}"><i class="bx bx-map"></i><span>Карты сокровищ</span></a></li>
                    <li class="{{ request()->routeIs('admin.trade.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.trade.index') }}"><i class="bx bx-transfer"></i><span>Вольный торг</span></a>
                    </li>
                    <li class="{{ request()->routeIs('admin.holiday_gifts.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.holiday_gifts.index') }}"><i class="bx bx-gift"></i><span>Праздничные подарки</span></a>
                    </li>
                    <li class="{{ request()->routeIs('admin.item_spawns.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.item_spawns.index') }}"><i class="bx bx-leaf"></i><span>Появление предметов</span></a>
                    </li>
                    <li class="{{ request()->routeIs('admin.weather.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.weather.index') }}"><i class="bx bx-cloud-lightning"></i><span>Погода</span></a>
                    </li>
                    <li class="{{ request()->routeIs('admin.secret_knowledge*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.secret_knowledge') }}"><i class="bx bx-book-open"></i><span>Тайные знания</span></a>
                    </li>
                    <li class="{{ request()->routeIs('admin.dashboard') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">
                            <i class="bx bx-home-alt" aria-hidden="true"></i>
                            <span>Дашборд</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.scheduled_tasks.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.scheduled_tasks.index') }}">
                            <i class="bx bx-time-five" aria-hidden="true"></i>
                            <span>Планировщик</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.chat.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.chat.index') }}">
                            <i class="bx bx-message-rounded-dots" aria-hidden="true"></i>
                            <span>Чат</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.race', 'admin.race.info') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.race') }}">
                            <i class="bx bx-cube" aria-hidden="true"></i>
                            <span>Расы</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.maps', 'admin.map.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.maps') }}">
                            <i class="bx bx-map" aria-hidden="true"></i>
                            <span>Карты</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.location-gates', 'admin.location-gate.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.location-gates') }}">
                            <i class="bx bx-key" aria-hidden="true"></i>
                            <span>Врата локаций</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.location-traps', 'admin.location-trap.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.location-traps') }}">
                            <i class="bx bx-error" aria-hidden="true"></i>
                            <span>Ловушки локаций</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.npc', 'admin.npc.create', 'admin.npc.info') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.npc') }}">
                            <i class="bx bx-map" aria-hidden="true"></i>
                            <span>НПС</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.npc.dialogues', 'admin.npc.dialogue.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.npc.dialogues') }}">
                            <i class="bx bx-conversation" aria-hidden="true"></i>
                            <span>Диалоги НПС</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.skills', 'admin.skill.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.skills') }}">
                            <i class="bx bx-loader-circle" aria-hidden="true"></i>
                            <span>Навыки</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.magic_skills', 'admin.magic_skill.*', 'admin.effects', 'admin.effect.*') ? 'nav-active nav-parent nav-expanded' : 'nav-parent' }}">
                        <a class="nav-link" href="#">
                            <i class="bx bx-atom" aria-hidden="true"></i>
                            <span>Магия</span>
                        </a>
                        <ul class="nav nav-children">
                            <li class="{{ request()->routeIs('admin.magic_skills', 'admin.magic_skill.*') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.magic_skills') }}">Заклинания</a>
                            </li>
                            <li class="{{ request()->routeIs('admin.effects', 'admin.effect.*') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.effects') }}">Эффекты</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ request()->routeIs('admin.items', 'admin.item.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.items') }}">
                            <i class="bx bx-package" aria-hidden="true"></i>
                            <span>Предметы</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.item_assemblies.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.item_assemblies.index') }}">
                            <i class="bx bx-layer" aria-hidden="true"></i><span>Сборки предметов</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.item_logs', 'admin.purchase_logs.*', 'admin.login_history.*') ? 'nav-active nav-parent nav-expanded' : 'nav-parent' }}">
                        <a class="nav-link" href="#">
                            <i class="bx bx-history" aria-hidden="true"></i>
                            <span>Логи</span>
                        </a>
                        <ul class="nav nav-children">
                            <li class="{{ request()->routeIs('admin.item_logs') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.item_logs') }}">Предметы</a>
                            </li>
                            <li class="{{ request()->routeIs('admin.purchase_logs.*') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.purchase_logs.index') }}">Покупки</a>
                            </li>
                            <li class="{{ request()->routeIs('admin.login_history.*') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.login_history.index') }}">Входы</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ request()->routeIs('admin.boss_abilities', 'admin.boss_ability.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.boss_abilities') }}">
                            <i class="bx bx-meteor" aria-hidden="true"></i>
                            <span>Способности боссов</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.injury_types', 'admin.injury_type.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.injury_types') }}">
                            <i class="bx bx-band-aid" aria-hidden="true"></i>
                            <span>Травмы</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.players', 'admin.player.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.players') }}">
                            <i class="bx bx-user" aria-hidden="true"></i>
                            <span>Игроки</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.clans', 'admin.clan.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.clans') }}">
                            <i class="bx bx-group" aria-hidden="true"></i>
                            <span>Кланы</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.clan_levels', 'admin.clan_level.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.clan_levels') }}">
                            <i class="bx bx-bar-chart-alt-2" aria-hidden="true"></i>
                            <span>Уровни клана</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.clan_warehouse_levels', 'admin.clan_warehouse_level.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.clan_warehouse_levels') }}">
                            <i class="bx bx-archive" aria-hidden="true"></i>
                            <span>Клановое хранилище</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.clan_skills', 'admin.clan_skill.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.clan_skills') }}">
                            <i class="bx bx-star" aria-hidden="true"></i>
                            <span>Клановые навыки</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.reputations', 'admin.reputation.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.reputations') }}">
                            <i class="bx bx-medal" aria-hidden="true"></i>
                            <span>Репутации</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.influence.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.influence.index') }}">
                            <i class="bx bx-crown" aria-hidden="true"></i>
                            <span>Влияние</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.quests', 'admin.quest.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.quests') }}">
                            <i class="bx bx-task" aria-hidden="true"></i>
                            <span>Квесты</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.monsters', 'admin.monster.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.monsters') }}">
                            <i class="bx bx-ghost" aria-hidden="true"></i>
                            <span>Монстры</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.dungeons', 'admin.dungeon.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.dungeons') }}">
                            <i class="bx bx-grid-alt" aria-hidden="true"></i>
                            <span>Данжи</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.god_treasury', 'admin.god_treasury.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.god_treasury') }}">
                            <i class="bx bx-diamond" aria-hidden="true"></i>
                            <span>Сокровищница богов</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.structures', 'admin.structure.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.structures') }}">
                            <i class="bx bx-layout" aria-hidden="true"></i>
                            <span>Построение</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.payment_orders.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.payment_orders.index') }}"><i class="bx bx-receipt" aria-hidden="true"></i><span>Платежи и ордера</span></a>
                    </li>
                    <li class="{{ request()->routeIs('admin.premium.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.premium.index') }}"><i class="bx bx-crown" aria-hidden="true"></i><span>Премиум</span></a>
                    </li>
                    <li class="{{ request()->routeIs('admin.bank.stocks', 'admin.bank.stock.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.bank.stocks') }}">
                            <i class="bx bx-trending-up" aria-hidden="true"></i>
                            <span>Акции банка</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.action', 'admin.action.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.action') }}">
                            <i class="bx bx-loader-circle" aria-hidden="true"></i>
                            <span>Действия на локации</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.docs.*') ? 'nav-active nav-parent nav-expanded' : 'nav-parent' }}">
                        <a class="nav-link" href="#">
                            <i class="bx bx-book-open" aria-hidden="true"></i>
                            <span>Документация</span>
                        </a>
                        <ul class="nav nav-children">
                            <li class="{{ request()->routeIs('admin.docs.dungeon') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.docs.dungeon') }}">Данжи</a>
                            </li>
                            <li class="{{ request()->routeIs('admin.docs.clan') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.docs.clan') }}">Кланы</a>
                            </li>
                            <li class="{{ request()->routeIs('admin.docs.battle') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.docs.battle') }}">Боевой треугольник</a>
                            </li>
                            <li class="{{ request()->routeIs('admin.docs.runes-gems') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.docs.runes-gems') }}">Руны и камни</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ request()->routeIs('admin.referral.*') ? 'nav-active nav-parent nav-expanded' : 'nav-parent' }}">
                        <a class="nav-link" href="#">
                            <i class="bx bx-share-alt" aria-hidden="true"></i>
                            <span>Рефералы</span>
                        </a>
                        <ul class="nav nav-children">
                            <li class="{{ request()->routeIs('admin.referral.stages') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.referral.stages') }}">Этапы наград</a>
                            </li>
                            <li class="{{ request()->routeIs('admin.referral.stats') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.referral.stats') }}">Статистика</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ request()->routeIs('admin.event.*') ? 'nav-active nav-parent nav-expanded' : 'nav-parent' }}">
                        <a class="nav-link" href="#">
                            <i class="bx bx-calendar-event" aria-hidden="true"></i>
                            <span>События</span>
                        </a>
                        <ul class="nav nav-children">
                            <li class="{{ request()->routeIs('admin.event.appearances.*') ? 'nav-active' : '' }}"><a class="nav-link" href="{{ route('admin.event.appearances.index') }}">Событийные появления</a></li>
                            <li class="{{ request()->routeIs('admin.event.world-events.*') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.event.world-events.index') }}">Мировые события</a>
                            </li>
                            <li class="{{ request()->routeIs('admin.event.activities', 'admin.event.activity.*') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.event.activities') }}">Активности</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ request()->routeIs('admin.news', 'admin.news.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.news') }}">
                            <i class="bx bx-news" aria-hidden="true"></i>
                            <span>Новости</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.launch-subscriptions.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.launch-subscriptions.index') }}">
                            <i class="bx bx-envelope" aria-hidden="true"></i>
                            <span>Подписки на открытие</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.library.*') ? 'nav-active nav-parent nav-expanded' : 'nav-parent' }}">
                        <a class="nav-link" href="#">
                            <i class="bx bx-library" aria-hidden="true"></i>
                            <span>Библиотека</span>
                        </a>
                        <ul class="nav nav-children">
                            <li class="{{ request()->routeIs('admin.library.articles.*') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.library.articles.index') }}">Статьи</a>
                            </li>
                            <li class="{{ request()->routeIs('admin.library.categories.*') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.library.categories.index') }}">Категории</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ request()->routeIs('admin.forum.*') ? 'nav-active nav-parent nav-expanded' : 'nav-parent' }}">
                        <a class="nav-link" href="#">
                            <i class="bx bx-message-square-dots" aria-hidden="true"></i>
                            <span>Форум</span>
                        </a>
                        <ul class="nav nav-children">
                            <li class="{{ request()->routeIs('admin.forum.sections.*') ? 'nav-active' : '' }}">
                                <a class="nav-link" href="{{ route('admin.forum.sections.index') }}">Категории</a>
                            </li>
                        </ul>
                    </li>
                    <li class="{{ request()->routeIs('admin.post.send', 'admin.post.send.store') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.post.send') }}">
                            <i class="bx bx-envelope" aria-hidden="true"></i>
                            <span>Почта</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('admin.post.administration.*') ? 'nav-active' : '' }}">
                        <a class="nav-link" href="{{ route('admin.post.administration.index') }}">
                            <i class="bx bx-support" aria-hidden="true"></i>
                            <span>Обращения к администрации</span>
                        </a>
                    </li>
                    {{-- Временное скрытие пунктов демо-шаблона Porto ниже «Почта». --}}
                    {{--
                    <li class="nav-parent">
                        <a class="nav-link" href="#">
                            <i class="bx bx-cart-alt" aria-hidden="true"></i>
                            <span>eCommerce</span>
                        </a>
                        <ul class="nav nav-children">
                            <li>
                                <a class="nav-link" href="ecommerce-dashboard.html">
                                    Dashboard
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-products-list.html">
                                    Products List
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-products-form.html">
                                    Products Form
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-category-list.html">
                                    Categories List
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-category-form.html">
                                    Category Form
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-coupons-list.html">
                                    Coupons List
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-coupons-form.html">
                                    Coupons Form
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-orders-list.html">
                                    Orders List
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-orders-detail.html">
                                    Orders Detail
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-customers-list.html">
                                    Customers List
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ecommerce-customers-form.html">
                                    Customers Form
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a class="nav-link" href="mailbox-folder.html">
                            <span class="float-end badge badge-primary">182</span>
                            <i class="bx bx-envelope" aria-hidden="true"></i>
                            <span>Mailbox</span>
                        </a>
                    </li>
                    <li class="nav-parent">
                        <a class="nav-link" href="#">
                            <i class="bx bx-layout" aria-hidden="true"></i>
                            <span>Layouts</span>
                        </a>
                        <ul class="nav nav-children">
                            <li>
                                <a class="nav-link" href="index.html">
                                    Landing Page
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="layouts-default.html">
                                    Default
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="layouts-modern.html">
                                    Modern
                                </a>
                            </li>
                            <li class="nav-parent">
                                <a>
                                    Boxed
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a class="nav-link" href="layouts-boxed.html">
                                            Static Header
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="layouts-boxed-fixed-header.html">
                                            Fixed Header
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li class="nav-parent">
                                <a>
                                    Horizontal Menu Header
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a class="nav-link" href="layouts-header-menu.html">
                                            Pills
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="layouts-header-menu-stripe.html">
                                            Stripe
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="layouts-header-menu-top-line.html">
                                            Top Line
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li>
                                <a class="nav-link" href="layouts-dark.html">
                                    Dark
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="layouts-dark-header.html">
                                    Dark Header
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="layouts-two-navigations.html">
                                    Two Navigations
                                </a>
                            </li>
                            <li class="nav-parent">
                                <a>
                                    Tab Navigation
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a class="nav-link" href="layouts-tab-navigation-dark.html">
                                            Tab Navigation Dark
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="layouts-tab-navigation.html">
                                            Tab Navigation Light
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="layouts-tab-navigation-boxed.html">
                                            Tab Navigation Boxed
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li>
                                <a class="nav-link" href="layouts-light-sidebar.html">
                                    Light Sidebar
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="layouts-left-sidebar-collapsed.html">
                                    Left Sidebar Collapsed
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="layouts-left-sidebar-scroll.html">
                                    Left Sidebar Scroll
                                </a>
                            </li>
                            <li class="nav-parent">
                                <a>
                                    Left Sidebar Big Icons
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a class="nav-link" href="layouts-left-sidebar-big-icons.html">
                                            Left Sidebar Big Icons Dark
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="layouts-left-sidebar-big-icons-light.html">
                                            Left Sidebar Big Icons Light
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li class="nav-parent">
                                <a>
                                    Left Sidebar Panel
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a class="nav-link" href="layouts-left-sidebar-panel.html">
                                            Left Sidebar Panel Dark
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="layouts-left-sidebar-panel-light.html">
                                            Left Sidebar Panel Light
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li class="nav-parent">
                                <a>
                                    Left Sidebar Sizes
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a class="nav-link" href="layouts-sidebar-sizes-xs.html">
                                            Left Sidebar XS
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="layouts-sidebar-sizes-sm.html">
                                            Left Sidebar SM
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="layouts-sidebar-sizes-md.html">
                                            Left Sidebar MD
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li>
                                <a class="nav-link" href="layouts-square-borders.html">
                                    Square Borders
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-parent">
                        <a class="nav-link" href="#">
                            <i class="bx bx-file" aria-hidden="true"></i>
                            <span>Pages</span>
                        </a>
                        <ul class="nav nav-children">
                            <li>
                                <a class="nav-link" href="pages-signup.html">
                                    Sign Up
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-signin.html">
                                    Sign In
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-recover-password.html">
                                    Recover Password
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-lock-screen.html">
                                    Locked Screen
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-user-profile.html">
                                    User Profile
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-session-timeout.html">
                                    Session Timeout
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-calendar.html">
                                    Calendar
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-timeline.html">
                                    Timeline
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-media-gallery.html">
                                    Media Gallery
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-invoice.html">
                                    Invoice
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-blank.html">
                                    Blank Page
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-404.html">
                                    404
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-500.html">
                                    500
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-log-viewer.html">
                                    Log Viewer
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="pages-search-results.html">
                                    Search Results
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-parent">
                        <a class="nav-link" href="#">
                            <i class="bx bx-cube" aria-hidden="true"></i>
                            <span>UI Elements</span>
                        </a>
                        <ul class="nav nav-children">
                            <li>
                                <a class="nav-link" href="ui-elements-typography.html">
                                    Typography
                                </a>
                            </li>
                            <li class="nav-parent">
                                <a class="nav-link" href="#">
                                    Icons <span class="mega-sub-nav-toggle toggled float-end" data-toggle="collapse" data-target=".mega-sub-nav-sub-menu-1"></span>
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a class="nav-link" href="ui-elements-icons-elusive.html">
                                            Elusive
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="ui-elements-icons-font-awesome.html">
                                            Font Awesome
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="ui-elements-icons-line-icons.html">
                                            Line Icons
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="ui-elements-icons-meteocons.html">
                                            Meteocons
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="ui-elements-icons-box-icons.html">
                                            Box Icons
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-tabs.html">
                                    Tabs
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-cards.html">
                                    Cards
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-widgets.html">
                                    Widgets
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-portlets.html">
                                    Portlets
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-buttons.html">
                                    Buttons
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-alerts.html">
                                    Alerts
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-notifications.html">
                                    Notifications
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-modals.html">
                                    Modals
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-lightbox.html">
                                    Lightbox
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-progressbars.html">
                                    Progress Bars
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-sliders.html">
                                    Sliders
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-carousels.html">
                                    Carousels
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-accordions.html">
                                    Accordions
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-toggles.html">
                                    Toggles
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-nestable.html">
                                    Nestable
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-tree-view.html">
                                    Tree View
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-scrollable.html">
                                    Scrollable
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-grid-system.html">
                                    Grid System
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-charts.html">
                                    Charts
                                </a>
                            </li>
                            <li class="nav-parent">
                                <a class="nav-link" href="#">
                                    Animations <span class="mega-sub-nav-toggle toggled float-end" data-toggle="collapse" data-target=".mega-sub-nav-sub-menu-2"></span>
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a class="nav-link" href="ui-elements-animations-appear.html">
                                            Appear
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="ui-elements-animations-hover.html">
                                            Hover
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li class="nav-parent">
                                <a class="nav-link" href="#">
                                    Loading <span class="mega-sub-nav-toggle toggled float-end" data-toggle="collapse" data-target=".mega-sub-nav-sub-menu-3"></span>
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a class="nav-link" href="ui-elements-loading-overlay.html">
                                            Overlay
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link" href="ui-elements-loading-progress.html">
                                            Progress
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li>
                                <a class="nav-link" href="ui-elements-extra.html">
                                    Extra
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-parent">
                        <a class="nav-link" href="#">
                            <i class="bx bx-map" aria-hidden="true"></i>
                            <span>Maps</span>
                        </a>
                        <ul class="nav nav-children">
                            <li>
                                <a class="nav-link" href="maps-google-maps.html">
                                    Basic
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="maps-google-maps-builder.html">
                                    Map Builder
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="maps-vector.html">
                                    Vector
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a class="nav-link" href="extra-ajax-made-easy.html">
                            <i class="bx bx-loader-circle" aria-hidden="true"></i>
                            <span>Ajax</span>
                        </a>
                    </li>
                    <li class="nav-parent">
                        <a class="nav-link" href="#">
                            <i class="bx bx-detail" aria-hidden="true"></i>
                            <span>Forms</span>
                        </a>
                        <ul class="nav nav-children">
                            <li>
                                <a class="nav-link" href="forms-basic.html">
                                    Basic
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="forms-advanced.html">
                                    Advanced
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="forms-validation.html">
                                    Validation
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="forms-layouts.html">
                                    Layouts
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="forms-wizard.html">
                                    Wizard
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="forms-code-editor.html">
                                    Code Editor
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-parent nav-expanded nav-active">
                        <a class="nav-link" href="#">
                            <i class="bx bx-table" aria-hidden="true"></i>
                            <span>Tables</span>
                        </a>
                        <ul class="nav nav-children">
                            <li class="nav-active">
                                <a class="nav-link" href="tables-basic.html">
                                    Basic
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="tables-advanced.html">
                                    Advanced
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="tables-responsive.html">
                                    Responsive
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="tables-editable.html">
                                    Editable
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="tables-ajax.html">
                                    Ajax
                                </a>
                            </li>
                            <li>
                                <a class="nav-link" href="tables-pricing.html">
                                    Pricing
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-parent">
                        <a class="nav-link" href="#">
                            <i class="bx bx-collection" aria-hidden="true"></i>
                            <span>Menu Levels</span>
                        </a>
                        <ul class="nav nav-children">
                            <li>
                                <a>
                                    First Level
                                </a>
                            </li>
                            <li class="nav-parent">
                                <a class="nav-link" href="#">
                                    Second Level
                                </a>
                                <ul class="nav nav-children">
                                    <li>
                                        <a>
                                            Second Level Link #1
                                        </a>
                                    </li>
                                    <li>
                                        <a>
                                            Second Level Link #2
                                        </a>
                                    </li>
                                    <li class="nav-parent">
                                        <a class="nav-link" href="#">
                                            Third Level
                                        </a>
                                        <ul class="nav nav-children">
                                            <li>
                                                <a>
                                                    Third Level Link #1
                                                </a>
                                            </li>
                                            <li>
                                                <a>
                                                    Third Level Link #2
                                                </a>
                                            </li>
                                        </ul>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <a class="nav-link" href="http://themeforest.net/item/porto-responsive-html5-template/4106987?ref=Okler">
                            <i class="bx bx-window-alt" aria-hidden="true"></i>
                            <span>Front-End <em class="not-included">(Not Included)</em></span>
                        </a>
                    </li>
                    <li>
                        <a class="nav-link" href="https://www.okler.net/forums/topic/porto-admin-changelog/">
                            <i class="bx bx-book-alt" aria-hidden="true"></i>
                            <span>Changelog</span>
                        </a>
                    </li>
                    --}}

                </ul>
            </nav>

            <hr class="separator" />
        </div>

        <script>
            // Maintain Scroll Position
            if (typeof localStorage !== 'undefined') {
                if (localStorage.getItem('sidebar-left-position') !== null) {
                    var initialPosition = localStorage.getItem('sidebar-left-position'),
                        sidebarLeft = document.querySelector('#sidebar-left .nano-content');

                    sidebarLeft.scrollTop = initialPosition;
                }
            }
        </script>

    </div>

</aside>
