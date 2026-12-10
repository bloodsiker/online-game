<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('ui.menu') }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body {
            height: 100%;
            overflow: hidden;
            font-family: Tahoma, sans-serif;
            font-size: 11px;
        }

        .canvas-menu-wrap {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            height: 100%;
        }
        #top_mnu_cont {
            width: 745px;
            height: 78px;
        }

        /* Fallback HTML menu (shown only if the canvas menu fails to start) */
        .menu-wrap {
            display: none;
            align-items: center;
            justify-content: center;
            height: 100%;
            gap: 2px;
            padding: 0 8px;
        }

        .menu-btn {
            display: inline-flex;
            align-items: center;
            height: 19px;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;

            background-image:
                url({{ asset('img/bg/btn/tbl-shp_menu-left-inact.gif') }}),
                url({{ asset('img/bg/btn/tbl-shp_menu-right-inact.gif') }}),
                url({{ asset('img/bg/btn/tbl-shp_menu-center-inact.gif') }});
            background-repeat: no-repeat, no-repeat, repeat-x;
            background-position: left center, right center, center center;
            padding: 0 20px;

            color: #461c0b;
            font-size: 11px;
            font-weight: bold;
            text-shadow: 0 1px 0 rgba(255,255,255,0.3);
        }

        .menu-btn:hover, .menu-btn:active {
            background-image:
                url({{ asset('img/bg/btn/tbl-shp_menu-left-act.gif') }}),
                url({{ asset('img/bg/btn/tbl-shp_menu-right-act.gif') }}),
                url({{ asset('img/bg/btn/tbl-shp_menu-center-act.gif') }});
            color: #ffe4aa;
            text-shadow: 0 1px 2px rgba(0,0,0,0.6);
        }

        .menu-sep {
            width: 5px;
            height: 19px;
            background: url({{ asset('img/bg/separator_v.gif') }}) center center no-repeat;
            margin: 0 3px;
            flex-shrink: 0;
        }

        .infoportal-menu { position: relative; flex-shrink: 0; }
        .infoportal-menu summary { list-style: none; }
        .infoportal-menu summary::-webkit-details-marker { display: none; }
        .infoportal-submenu {
            position: absolute;
            right: 0;
            top: 24px;
            display: flex;
            flex-direction: row-reverse;
            gap: 2px;
            animation: infoportal-reveal .2s ease-out;
        }
        @keyframes infoportal-reveal {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }
    </style>

    <script src="{{ asset('main/js/canvas/pixi.js') }}"></script>
    {{-- pixi-filters.js не нужен: обрезанный бандл использует только core-фильтры (ColorMatrix/Alpha) --}}
    <script src="{{ asset('main/js/canvas/canvas.all.js') }}"></script>
    <script src="{{ asset('js/menu-bitmap-font.js') }}?v={{ filemtime(public_path('js/menu-bitmap-font.js')) }}"></script>
</head>
<body>

@php($clanMenuUrl = auth()->user()?->clanMembership !== null ? route('clan.member') : route('clan.rating'))

<div class="canvas-menu-wrap">
    <div id="top_mnu_cont"></div>
</div>

{{-- Fallback: обычное HTML-меню, включается если канвас не стартовал --}}
<div class="menu-wrap" id="html-menu">
    <a class="menu-btn" href="#" onclick="menuGo(true, '{{ route('location') }}'); return false;">{{ __('ui.location') }}</a>
    <a class="menu-btn" href="#" onclick="goToGathering(); return false;">{{ __('ui.gathering') }}</a>
    <a class="menu-btn" data-tutorial-character href="#" onclick="processMenu('m_character'); return false;">{{ __('ui.character') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('character.professions') }}', true); return false;">{{ __('ui.professions') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('settings') }}', true); return false;">{{ __('ui.settings') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('backpack') }}', true); return false;">{{ __('ui.backpack') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ $clanMenuUrl }}', true); return false;">{{ __('ui.clan') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(true, '{{ route('quests') }}', true); return false;">{{ __('ui.quests') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('dungeon.index') }}', true); return false;">{{ __('ui.dungeon') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('maps') }}', true); return false;">{{ __('ui.maps') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('friends') }}', true); return false;">{{ __('ui.friends') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(true, '{{ route('rating') }}', true); return false;">{{ __('ui.rating') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('referral') }}', true); return false;">{{ __('ui.referral') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('premium.shop') }}', true); return false;">{{ __('ui.premium') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('events') }}', true); return false;">{{ __('ui.events') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('post') }}', true); return false;">{{ __('ui.post') }}</a>
    <a class="menu-btn" href="#" onclick="menuGo(false, '{{ route('fights') }}', true); return false;">{{ __('ui.fights') }}</a>
    <details class="infoportal-menu">
        <summary class="menu-btn">{{ __('ui.infoportal') }}</summary>
        <div class="infoportal-submenu">
            <a class="menu-btn" href="{{ route('forum.index') }}" target="_blank" rel="noopener">{{ __('ui.forum') }}</a>
            <a class="menu-btn" href="{{ route('library.index') }}" target="_blank" rel="noopener">{{ __('ui.library') }}</a>
            <a class="menu-btn" href="{{ config('game.telegram_channel') }}" target="_blank" rel="noopener" onclick="processMenu('m_telegram'); return false;">Telegram</a>
        </div>
    </details>
</div>

<script>
    function menuGo(showMap, url, hideHero) {
        window.top.toggleMap(showMap);
        window.top.toLocation(url, hideHero);
    }

    async function goToGathering() {
        try {
            var response = await fetch('{{ route('gathering.availability') }}', {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            var availability = await response.json();

            if (!response.ok || !availability.available) {
                window.top.openGameMessageModal({
                    title: {{ \Illuminate\Support\Js::from(__('Добыча ресурсов')) }},
                    message: availability.message || {{ \Illuminate\Support\Js::from(__('На этой локации невозможно добывать ресурсы.')) }},
                });
                return;
            }

            menuGo(false, '{{ route('gathering') }}', true);
        } catch (error) {
            window.top.openGameMessageModal({
                title: {{ \Illuminate\Support\Js::from(__('Добыча ресурсов')) }},
                message: {{ \Illuminate\Support\Js::from(__('Не удалось проверить доступность добычи. Попробуйте ещё раз.')) }},
            });
        }
    }

    // Команды из public/data/locale/ru/topMenu.xml → роуты игры
    var menuCommands = {
        m_location:    function () { menuGo(true,  '{{ route('location') }}'); },
        m_gathering:   function () { goToGathering(); },
        m_character:   function () { menuGo(true,  '{{ route('character') }}', true); },
        m_professions: function () { menuGo(false, '{{ route('character.professions') }}', true); },
        m_backpack:    function () { menuGo(false, '{{ route('backpack') }}', true); },
        m_clan:        function () { menuGo(false, '{{ $clanMenuUrl }}', true); },
        m_quests:      function () { menuGo(true,  '{{ route('quests') }}', true); },
        m_dungeon:     function () { menuGo(false, '{{ route('dungeon.index') }}', true); },
        m_maps:        function () { menuGo(false, '{{ route('maps') }}', true); },
        m_friends:     function () { menuGo(false, '{{ route('friends') }}', true); },
        m_rating:      function () { menuGo(true,  '{{ route('rating') }}', true); },
        m_referral:    function () { menuGo(false, '{{ route('referral') }}', true); },
        m_premium:     function () { menuGo(false, '{{ route('premium.shop') }}', true); },
        m_events:      function () { menuGo(false, '{{ route('events') }}', true); },
        m_post:        function () { menuGo(false, '{{ route('post') }}', true); },
        m_fights:      function () { menuGo(false, '{{ route('fights') }}', true); },
        m_forum:       function () { window.open(@json(route('forum.index')), '_blank', 'noopener'); },
        m_library:     function () { window.open(@json(route('library.index')), '_blank', 'noopener'); },
        m_telegram:    function () {
            // Канал игры (config/game.php → telegram_channel); пока ссылка не задана — сообщение, как раньше.
            var url = @json((string) config('game.telegram_channel'));
            if (!url) { window.top.systemInfo(@json(__('ui.telegram_missing')), 'Telegram'); return; }
            window.open(url, '_blank', 'noopener');
        },
        m_settings:    function () { menuGo(false, '{{ route('settings') }}', true); }
    };

    // Канвас-меню вызывает глобальный processMenu(command) при клике по пункту
    function processMenu(command) {
        if (menuCommands[command]) menuCommands[command]();
    }

    function characterTutorialMenuRect() {
        const fallback = document.querySelector('[data-tutorial-character]');
        if (fallback.getClientRects().length) return fallback.getBoundingClientRect();

        const menu = document.querySelector('#top_mnu_cont canvas');
        const parentItem = window.top_mnu?.main?.view?.items?.find(item => item.data.id === 3);
        const submenuOpen = parentItem?.mode === 1;
        const item = submenuOpen ? parentItem.items?.find(item => item.data.id === 21) : parentItem;
        const bounds = item?.back?.getBounds();
        if (!menu || !bounds?.width || !bounds.height) return null;

        const rect = menu.getBoundingClientRect();
        const scaleX = rect.width / 745;
        const scaleY = rect.height / 78;
        const target = new DOMRect(
            rect.left + bounds.x * scaleX,
            rect.top + bounds.y * scaleY,
            bounds.width * scaleX,
            bounds.height * scaleY,
        );
        target.step = submenuOpen ? 'submenu' : 'menu';
        return target;
    }

    // Пункты подменю «Персонаж» (21-25) мигать не умеют — вместо них мигает родитель (id 3)
    var buttonIds = {
        location: 1, gathering: 2, character: 3, backpack: 4, clan: 3,
        quests: 5, dungeon: 6, maps: 7, friends: 3, rating: 8, referral: 3, premium: 9,
        events: 10, post: 11, fights: 12, infoportal: 13, settings: 3
    };
    var menuButtonBlinkStates = {};

    // Мигание кнопки из родителя:
    // document.getElementById('menu-frame').contentWindow.blinkButton('quests', true)
    function blinkButton(name, status) {
        menuButtonBlinkStates[name] = !!status;

        if (window.top_mnu && buttonIds[name]) {
            window.top_mnu.blinkButton(buttonIds[name], !!status);
        }
    }

    function showFallbackMenu() {
        document.querySelector('.canvas-menu-wrap').style.display = 'none';
        document.getElementById('html-menu').style.display = 'flex';
    }

    try {
        // canvas.Config.init() строит пути от домена (/images/data/...);
        // задаём их заранее, чтобы ресурсы читались из public/data/
        var C = canvas.Config;
        C.domain = location.origin;
        C.wwwPath = '/';
        C.dataPath = '/data/';
        C.imgPath = '/data/canvas/';
        C.soundsPath = C.imgPath + 'sounds/';
        C.fontsPath = C.imgPath + 'fonts/';
        C.ui = C.imgPath + 'ui/';
        C.effectsAtlasPath = C.imgPath + 'effects/';
        C.effectsPath = C.imgPath + 'effects/mci/';
        C.localePath = C.imgPath + 'locale/';
        C.effects = C.imgPath + 'effects/effects.json';
        C.entryPoint = '/entry_point.php';
        C.isMobile = canvas.isMobile();
        C.initLang('ru');

        // Часть иконок верхнего меню загружается отдельными WebP-файлами.
        var getImage = canvas.ResourceLoader.getImage;
        var externalTopIconPaths = {
            'top/mining': '/data/canvas/ui/mining.webp',
            'top/quest': '/data/canvas/ui/quest.webp',
            'top/inst': '/data/canvas/ui/dungeon.webp',
            'top/char_portrait': '/data/canvas/ui/player.webp',
            'top/prof': '/data/canvas/ui/prof.webp',
            'top/post': '/data/canvas/ui/mail.webp',
            'top/world': '/data/canvas/ui/map.webp',
            'top/forum': '/data/canvas/ui/forum.webp',
            'top/library': '/data/canvas/ui/library.webp',
            'top/telegram': '/data/canvas/ui/telegram.webp',
        };
        canvas.ResourceLoader.getImage = function (atlas, frame) {
            if (externalTopIconPaths[frame]) {
                return canvas.px.Texture.fromImage(externalTopIconPaths[frame]);
            }
            return getImage.apply(canvas.ResourceLoader, arguments);
        };

        // В атласе иконки двух размеров (57x59 и 45x51 — прод использовал мелкие
        // только в подменю); растягиваем иконку до подложки item_back.
        // Якорь ставим в центр — нужно для пульсации иконки (масштаб от центра, не от угла).
        var ItemView = canvas.app.topMenu.view.ItemView;
        var itemViewInit = ItemView.prototype.init;
        ItemView.prototype.init = function () {
            itemViewInit.call(this);
            if (this.isSmall && this.image && ['forum', 'library', 'telegram'].indexOf(this.data.pict) >= 0) {
                var submenuImage = this.image;
                var fitSubmenuIcon = function () {
                    var scale = Math.min(45 / submenuImage.texture.width, 51 / submenuImage.texture.height) * 0.95;
                    submenuImage.scale.set(scale);
                    submenuImage.position.set(8 + (45 - submenuImage.width) / 2, (51 - submenuImage.height) / 2);
                };
                if (submenuImage.texture.baseTexture.hasLoaded) {
                    fitSubmenuIcon();
                } else {
                    submenuImage.texture.baseTexture.once('loaded', fitSubmenuIcon);
                }
            }
            var isExternalTopIcon = ['mining', 'quest', 'inst', 'post', 'world', 'prof'].indexOf(this.data.pict) >= 0;
            var needsExternalTopIconFit = ['mining', 'quest', 'inst'].indexOf(this.data.pict) >= 0;
            if (!this.isSmall && this.image && !isExternalTopIcon) {
                this.image.width = 57;
                this.image.height = 59;
                this.image.anchor.set(0.5, 0.5);
                this.image.position.set(6 + 57 / 2, 0 + 59 / 2);
                // У разных иконок в атласе разный исходный размер текстуры,
                // поэтому вычисленный выше scale — не обязательно 1. Запоминаем
                // его как «базовый», чтобы пульсация отталкивалась именно от него.
                this.image.baseScaleX = this.image.scale.x;
                this.image.baseScaleY = this.image.scale.y;
            }
            // Внешние WebP-иконки загружаются отдельными файлами, не из атласа.
            // Не задаём размеры до события loaded: при нулевых размерах текстуры
            // Pixi вычисляет бесконечный scale и изображение перекрывает меню.
            if (!this.isSmall && this.image && needsExternalTopIconFit) {
                var externalIconImage = this.image;
                var fitExternalTopIcon = function () {
                    externalIconImage.width = 57;
                    externalIconImage.height = 59;
                    externalIconImage.anchor.set(0.5, 0.5);
                    externalIconImage.position.set(6 + 57 / 2, 59 / 2);
                    externalIconImage.baseScaleX = externalIconImage.scale.x;
                    externalIconImage.baseScaleY = externalIconImage.scale.y;
                };
                if (externalIconImage.texture.baseTexture.hasLoaded) {
                    fitExternalTopIcon();
                } else {
                    externalIconImage.texture.baseTexture.once('loaded', fitExternalTopIcon);
                }
            }
            // Для почты и карты не меняем размер или якорь WebP-иконки.
            // Запоминаем лишь исходный масштаб, чтобы пульсация непрочитанных писем работала.
            if (!this.isSmall && this.image && ['post', 'world'].indexOf(this.data.pict) >= 0) {
                var rawExternalIcon = this.image;
                var rememberRawExternalIconScale = function () {
                    rawExternalIcon.baseScaleX = rawExternalIcon.scale.x;
                    rawExternalIcon.baseScaleY = rawExternalIcon.scale.y;
                };
                if (rawExternalIcon.texture.baseTexture.hasLoaded) {
                    rememberRawExternalIconScale();
                } else {
                    rawExternalIcon.texture.baseTexture.once('loaded', rememberRawExternalIconScale);
                }
            }
            if (this.isSmall && this.image && this.data.pict === 'char_portrait') {
                this.image.y += 3;
                this.image.x -= 3;
            }
            if (this.isSmall && this.image && this.data.pict === 'prof') {
                this.image.y += 3;
                this.image.x -= 3;
            }
            if (!this.isSmall && this.image && this.data.pict === 'post') {
                this.image.y += 3;
            }
        };

        // У почты убираем стандартную золотую мигающую обводку — оставляем только пульсацию иконки
        var itemViewStartBlink = ItemView.prototype.startBlink;
        ItemView.prototype.startBlink = function () {
            if (this.data.pict === 'post') return;
            itemViewStartBlink.call(this);
        };

        // Пульсация непрочитанных писем не должна перехватывать обычный hover пункта.
        var itemViewOverHandler = ItemView.prototype.overHandler;
        ItemView.prototype.overHandler = function () {
            if (this.data.pict === 'post') {
                this.mailHovering = true;
            }
            itemViewOverHandler.call(this);
        };

        var itemViewOutHandler = ItemView.prototype.outHandler;
        ItemView.prototype.outHandler = function () {
            if (this.data.pict === 'post') {
                this.mailHovering = false;
            }
            itemViewOutHandler.call(this);
        };

        // Ряд иконок центрируется по ширине канваса (движок прижимает его влево)
        var topMenuReady = canvas.app.CanvasTopMenu.prototype.ready;
        canvas.app.CanvasTopMenu.prototype.ready = function () {
            window.extendMenuBitmapFont(canvas.px, canvas.px.BitmapText.fonts[canvas.Const.FONT_TAHOMA_11_BOLD_STROKE]);
            topMenuReady.call(this);
            this.main.x = Math.round((this.par.width - this.main.view.items.length * 55) / 2);

            Object.keys(menuButtonBlinkStates).forEach(function (name) {
                if (buttonIds[name]) {
                    this.blinkButton(buttonIds[name], menuButtonBlinkStates[name]);
                }
            }, this);
        };

        // Пульсация иконки мигающего пункта (увеличение/уменьшение) — эффект «пришло новое».
        // Почта использует плавный hover-подобный эффект всей кнопки.
        var PULSE_BASE_SCALE = 1.1;
        var PULSE_AMPLITUDE = 0.08;
        var PULSE_SPEED = 0.004;
        var MAIL_HOVER_SPEED = 0.0024;
        var MAIL_HOVER_SCALE = 0.12;
        var MAIL_RING_PERIOD = 2800;
        var MAIL_RING_FROM = [255, 214, 90];  // золотой в центре волны
        var MAIL_RING_TO = [255, 70, 110];    // розово-красный на краю
        var MAIL_RING_WAVES = 2;

        // Плавный переход цвета по мере расширения волны (линейная интерполяция RGB).
        function mailRingColor(t) {
            var r = Math.round(MAIL_RING_FROM[0] + (MAIL_RING_TO[0] - MAIL_RING_FROM[0]) * t);
            var g = Math.round(MAIL_RING_FROM[1] + (MAIL_RING_TO[1] - MAIL_RING_FROM[1]) * t);
            var b = Math.round(MAIL_RING_FROM[2] + (MAIL_RING_TO[2] - MAIL_RING_FROM[2]) * t);
            return (r << 16) | (g << 8) | b;
        }

        // Расходящиеся «волны» вокруг иконки почты при непрочитанных письмах — привлекают взгляд сильнее одной пульсации.
        function updateMailRing(item, on) {
            try {
                var ring = item.mailRing;
                if (!on) {
                    if (ring) ring.visible = false;
                    return;
                }
                if (!ring) {
                    ring = item.mailRing = new canvas.px.Graphics();
                    item.image.parent.addChild(ring);
                }
                var img = item.image;
                var anchorX = img.anchor ? img.anchor.x : 0;
                var anchorY = img.anchor ? img.anchor.y : 0;
                var cx = img.x + img.width * (0.5 - anchorX);
                var cy = img.y + img.height * (0.5 - anchorY);
                ring.visible = true;
                ring.clear();
                for (var wave = 0; wave < MAIL_RING_WAVES; wave++) {
                    var t = ((Date.now() / MAIL_RING_PERIOD) + wave / MAIL_RING_WAVES) % 1;
                    ring.lineStyle(1 + 3 * (1 - t), mailRingColor(t), 0.9 * (1 - t));
                    ring.drawCircle(cx, cy, 14 + 18 * t);
                }
            } catch (e) { /* декоративный эффект не должен ломать меню */ }
        }
        canvas.EventManager.addEventListener(canvas.app.topMenu.Event.ENTER_FRAME, null, function () {
            if (window.parent.updateCharacterTutorialMenu) {
                window.parent.updateCharacterTutorialMenu(characterTutorialMenuRect());
            }
            var model = canvas.app.topMenu.model;
            if (!model || !window.top_mnu) return;
            var items = window.top_mnu.main.view.items;
            for (var i = 0; i < items.length; i++) {
                var item = items[i];
                if (!item.image || item.image.baseScaleX === undefined) continue;
                var base = item.image.baseScaleX;
                var isBlinking = model.blinkIds.indexOf(item.data.id) >= 0;
                if (item.data.pict === 'post') {
                    item.image.scale.set(base);
                    item.image.rotation = 0;
                    updateMailRing(item, isBlinking && !item.mailHovering);
                    if (isBlinking && !item.mailHovering) {
                        var mailHoverProgress = (Math.sin(Date.now() * MAIL_HOVER_SPEED) + 1) / 2;
                        item.targetAlpha = 0.25 + 0.75 * mailHoverProgress;
                        item.targetScale = 1 + MAIL_HOVER_SCALE * mailHoverProgress;
                    } else if (!item.mailHovering) {
                        item.targetAlpha = 0;
                        item.targetScale = 1;
                    }
                    canvas.EventManager.addEventListener(canvas.app.topMenu.Event.ENTER_FRAME, null, item.frameHandler, item);
                } else {
                    if (isBlinking) {
                        item.image.scale.set(base * (PULSE_BASE_SCALE + PULSE_AMPLITUDE * Math.sin(Date.now() * PULSE_SPEED)));
                    } else if (item.image.scale.x !== base) {
                        item.image.scale.set(base);
                    }
                }
            }
        });

        window.top_mnu = new canvas.app.CanvasTopMenu({
            labels: @json(__('ui.menu_labels')),
            dragDropItems: '0',
            configXml: '/data/locale/ru/topMenu.xml?v=7',
            blink: '',
            js_popup: '1',
            lang: 'ru',
            locale_file: 'data/locale/ru/flash_translate.xml',
            width: 745,
            height: 78
        }, document.getElementById('top_mnu_cont'));
    } catch (e) {
        console.error('Canvas top menu failed, falling back to HTML menu:', e);
        showFallbackMenu();
    }
</script>

</body>
</html>
