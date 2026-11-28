<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Персонаж') }}</title>
    @include('interface::partials.game-translations')
    <link rel="stylesheet" type="text/css" href="{{ asset('css/main.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('css/hero.css') }}">
    <style>
        body {
            margin: 0;
            color: #f4d06e;
            font-family: Tahoma;
            font-size: 14px;
        }
        a {
            color: #000000;
        }
        a:hover{
            color: #353434
        }

        .card-money {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-image: url('/img/bg/bgg.gif');
            padding: 3px 12px;
            border-radius: 10px;
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, 0.2);
            font-size: 11px;
        }

        .avatar-frame {
            cursor: pointer;
        }

        .influence-card__title {
            position: relative;
            display: table;
            height: 22px;
            margin: 5px auto 7px;
            padding: 0 25px;
            box-sizing: border-box;
            background: url('{{ asset('img/bg/info/tbl-usi_label-center.gif') }}') repeat-x;
            color: #ffe9ba;
            font-size: 12px;
            font-weight: bold;
            line-height: 20px;
            text-align: center;
            text-shadow: 0 1px #4b160c;
            white-space: nowrap;
        }
        .influence-card__title::before,
        .influence-card__title::after {
            position: absolute;
            top: 0;
            width: 27px;
            height: 22px;
            content: '';
        }
        .influence-card__title::before {
            left: -23px;
            background: url('{{ asset('img/bg/info/tbl-usi_label-left.gif') }}') no-repeat;
        }
        .influence-card__title::after {
            right: -23px;
            background: url('{{ asset('img/bg/info/tbl-usi_label-right.gif') }}') no-repeat;
        }
        .influence-card__title a {
            position: relative;
            z-index: 1;
            display: block;
            color: #ffe9ba;
            text-decoration: none;
        }

        .hero-premium {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 190px;
            box-sizing: border-box;
            margin: 0 auto 6px;
            padding: 3px 10px;
            border: 1px solid #7a4010;
            border-radius: 10px;
            background: url('/img/bg/bgg.gif');
            box-shadow: inset 0 2px 5px rgba(0, 0, 0, .35), 0 0 0 1px rgba(240, 204, 136, .35);
            color: #6c382c;
            text-decoration: none;
            cursor: pointer;
        }
        .hero-premium:hover, .hero-premium:focus { text-decoration: none; }
        .hero-premium:hover { border-color: #b07030; box-shadow: inset 0 2px 5px rgba(0, 0, 0, .35), 0 0 0 1px rgba(240, 204, 136, .6); }
        .hero-premium[hidden] { display: none; }
        .hero-premium__crown {
            flex: 0 0 32px;
            width: 32px;
            height: 32px;
            background: url('{{ asset('main/images/bank-premium-levels.png') }}') no-repeat;
            background-size: 32px auto;
            background-position: 0 calc(var(--premium-level, 0) * -32px);
            filter: drop-shadow(0 1px 2px rgba(0, 0, 0, .6));
        }
        .hero-premium__time {
            font-size: 12px;
            font-weight: bold;
            line-height: 1.2;
            text-shadow: 0 1px rgba(255, 255, 255, .6);
            font-variant-numeric: tabular-nums;
        }
        .hero-premium:hover .hero-premium__time { color: #4a1a00; }

    </style>
</head>
<body>

@if($page->player->user->is_admin)
    <div class="influence-card__title">
        <a href="#" onclick="parent.openAdminToolsModal?.(); return false;">{{ __('Админ') }}</a>
    </div>
@endif

@php
    $premiumService = app(\App\Modules\Premium\Application\Services\PremiumBonusService::class);
    $premiumPeriod = $premiumService->period((int) $page->player->user_id);
    $premiumLevel = $premiumPeriod ? ($premiumService->level((int) $page->player->user_id)?->level ?? 0) : null;
@endphp
@if($premiumPeriod)
    <a class="hero-premium" id="heroPremium" href="{{ route('premium.status', absolute: false) }}" style="--premium-level: {{ $premiumLevel }}"
       data-remaining="{{ max(0, (int) now()->diffInSeconds($premiumPeriod->expires_at, false)) }}"
       title="{{ __('premium.level', ['level' => $premiumLevel]) }} — {{ $premiumPeriod->expires_at->format('d.m.Y H:i') }}"
       onclick="try { window.top.toLocation(this.getAttribute('href')); } catch (e) { window.open(this.href, 'location'); } return false;">
        <span class="hero-premium__crown" aria-hidden="true"></span>
        <span class="hero-premium__time" id="heroPremiumTime"></span>
    </a>
    <script>
        (() => {
            const box = document.getElementById('heroPremium');
            const label = document.getElementById('heroPremiumTime');
            const endsAt = performance.now() + Number(box.dataset.remaining) * 1000;
            const pad = n => String(n).padStart(2, '0');
            const tick = () => {
                const left = Math.max(0, Math.ceil((endsAt - performance.now()) / 1000));
                if (left <= 0) { box.hidden = true; return; }
                const days = Math.floor(left / 86400);
                const clock = pad(Math.floor(left % 86400 / 3600)) + ':' + pad(Math.floor(left % 3600 / 60)) + ':' + pad(left % 60);
                label.textContent = days > 0 ? days + @json(__('д')) + ' ' + clock : clock;
                setTimeout(tick, 1000);
            };
            tick();
        })();
    </script>
@endif

<table width="220" border="0" cellspacing="0" cellpadding="0">
    <tbody>
    <tr height="22">
        <td width="20" align="right" valign="bottom" class="tbl-shp-sml lt"><b></b></td>
        <td class="tbl-shp-sml tt" valign="top" align="center"></td>
        <td width="20" align="left" valign="bottom" class="tbl-shp-sml rt"><b></b></td>
    </tr>
    <tr>
        <td class="tbl-shp-sides ls">&nbsp;</td>
        <td class="tbl-usi_bg" valign="top" style="padding: 4px 0 4px 0">
            <div class="player-card">
                <div class="card-header">
                    <div class="level-info">
                        <div class="level-number" id="playerLevel">{{ $page->player->lvl }}</div>
                    </div>

                    <div class="stats-bars">
                        <div class="stat-bar">
                            <div class="stat-fill hp-fill" id="hpBar" style="width: {{ $page->player->getPercentHp() }}%"></div>
                            <div class="stat-text" id="hpText">{{ $page->player->hp_now }} / {{ $page->playerDecorator->getHpMax() }}</div>
                        </div>
                        <div class="stat-bar">
                            <div class="stat-fill mana-fill" id="manaBar" style="width: {{ $page->player->getPercentMp() }}%"></div>
                            <div class="stat-text" id="manaText">{{ $page->player->mp_now }} / {{ $page->playerDecorator->getMpMax() }}</div>
                        </div>
                    </div>
                </div>

                <div class="card-money">
                    <b class="redd">
                        <span title="{{ __('Монеты') }}">
                            <img src="{{ asset('img/icon/m_game.gif') }}" alt="{{ __('Монеты') }}" width="11" height="11" align="absmiddle">
                        </span>
                        <span id="playerMoney">
                              {{ format_money($page->player->user->money) }}
                        </span>
                    </b>
                    <b class="redd">
                        <span title="{{ __('Бриллиант') }}">
                            <img src="{{ asset('img/icon/m_dmd.gif') }}" alt="{{ __('Бриллиант') }}" width="11" height="11" align="absmiddle">
                        </span>
                        <span id="playerDiamond">
                            {{ format_money($page->player->user->diamond) }}
                        </span>
                    </b>
                </div>

                <div class="avatar-container">
                    <div class="avatar-frame">
                        <img src="{{ public_media_url(auth()->user()?->profile?->avatar, fallback: 'img/avatar/dark_elf.jpg') }}" alt="{{ __('Аватар гравця') }}" class="avatar-img" id="avatarImg">
                    </div>
                </div>

                <div class="experience-section">
                    <div class="exp-body">
                        <div class="exp-bar">
                            <div class="exp-fill" id="expBar" style="width: {{ $page->player->getPercentExp() }}%"></div>
                        </div>
                        <span class="exp-percentage" id="expPercentage">{{ $page->player->getPercentExp() }}%</span>
                    </div>

                </div>

                <div class="cooldown-section">
                    <div class="cooldown-bar">
                        <div class="cooldown-fill" id="cooldownBar" style="width: 0%"></div>
                    </div>
                </div>
            </div>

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

<br>

<div id="effectsContainer" style="display:none; margin-top: 4px;">
    <div class="effects-container">
        <div id="blessingsSection" class="effects-section">
            <div class="effects-list" id="blessingsList"></div>
        </div>
        <div id="cursesSection" class="effects-section curses" style="margin-top: 3px;">
            <div class="effects-list" id="cursesList"></div>
        </div>
    </div>
</div>

<script>
    // Симуляція отримання пошкодження
    function simulateDamage() {
        // Перевірка чи кнопка на cooldown
        if (parent.isCooldown) {
            return;
        }

        // Запуск cooldown
        startCooldown();

        const hpBar = document.getElementById('hpBar');
        const hpText = document.getElementById('hpText');
        const currentHP = parseInt(hpText.textContent.split(' / ')[0]);
        const maxHP = parseInt(hpText.textContent.split(' / ')[1]);

        const damage = Math.floor(Math.random() * 50) + 20;
        const newHP = Math.max(0, currentHP - damage);
        const hpPercentage = (newHP / maxHP) * 100;

        hpBar.style.width = hpPercentage + '%';
        hpText.textContent = `${newHP} / ${maxHP}`;

        // Симуляція витрати мани
        const manaBar = document.getElementById('manaBar');
        const manaText = document.getElementById('manaText');
        const currentMana = parseInt(manaText.textContent.split(' / ')[0]);
        const maxMana = parseInt(manaText.textContent.split(' / ')[1]);

        const manaCost = Math.floor(Math.random() * 30) + 10;
        const newMana = Math.max(0, currentMana - manaCost);
        const manaPercentage = (newMana / maxMana) * 100;

        manaBar.style.width = manaPercentage + '%';
        manaText.textContent = `${newMana} / ${maxMana}`;

        // Додавання досвіду
        const expBar = document.getElementById('expBar');
        const expPercentage = document.getElementById('expPercentage');
        const currentExp = parseFloat(expPercentage.textContent);
        const newExp = Math.min(100, currentExp + Math.random() * 5);

        expBar.style.width = newExp + '%';
        expPercentage.textContent = newExp.toFixed(1) + '%';

        // Перевірка на level up
        if (newExp >= 100) {
            levelUp();
        }
    }

    function startCooldown() {
        parent.startCooldown();
    }

    function levelUp(newLevel) {
        const levelElement = document.getElementById('playerLevel');
        const currentLevel = parseInt(levelElement.textContent);

        // Створюємо клон елемента для анімації старого рівня
        const levelClone = levelElement.cloneNode(true);
        levelClone.style.position = 'absolute';
        levelClone.style.top = '0';
        levelClone.style.top = '50%';
        levelClone.style.transform = 'translateX(-50%)';
        levelClone.classList.add('level-up-animation');

        // Додаємо клон до батьківського елемента
        levelElement.parentElement.style.position = 'relative';
        levelElement.parentElement.appendChild(levelClone);

        // Ховаємо оригінальний елемент на час анімації
        levelElement.style.opacity = '0';

        // Через невеликий час показуємо новий рівень
        setTimeout(() => {
            levelElement.textContent = newLevel;
            levelElement.style.opacity = '1';
            levelElement.classList.add('new-level-appear');

            // Видаляємо клон після завершення анімації
            setTimeout(() => {
                if (levelClone.parentElement) {
                    levelClone.parentElement.removeChild(levelClone);
                }
                levelElement.classList.remove('new-level-appear');
            }, 800);
        }, 600);

        // Скидання досвіду
        document.getElementById('expBar').style.width = '0%';
        document.getElementById('expPercentage').textContent = '0.0%';
    }

    // Поступове відновлення ресурсів
    // setInterval(() => {
    //     // Відновлення HP
    //     const hpBar = document.getElementById('hpBar');
    //     const hpText = document.getElementById('hpText');
    //     const [currentHP, maxHP] = hpText.textContent.split(' / ').map(Number);
    //
    //     if (currentHP < maxHP) {
    //         const newHP = Math.min(maxHP, currentHP + 2);
    //         hpBar.style.width = ((newHP / maxHP) * 100) + '%';
    //         hpText.textContent = `${newHP} / ${maxHP}`;
    //     }
    //
    //     // Відновлення мани
    //     const manaBar = document.getElementById('manaBar');
    //     const manaText = document.getElementById('manaText');
    //     const [currentMana, maxMana] = manaText.textContent.split(' / ').map(Number);
    //
    //     if (currentMana < maxMana) {
    //         const newMana = Math.min(maxMana, currentMana + 3);
    //         manaBar.style.width = ((newMana / maxMana) * 100) + '%';
    //         manaText.textContent = `${newMana} / ${maxMana}`;
    //     }
    // }, 2000);




    // ============================================
    // СИСТЕМА БЛАГОСЛОВЕНЬ ТА ПРОКЛЯТЬ
    // ============================================

    const activeEffects = {
        blessings: new Map(),
        curses: new Map()
    };

    // Ініціалізація
    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('cooldownBar').style.width = '100%';

        document.querySelector('.avatar-frame')?.addEventListener('click', () => {
            const characterUrl = '{{ route('character') }}';

            if (window.parent && typeof window.parent.sendDataToGame === 'function') {
                window.parent.sendDataToGame(characterUrl);
                return;
            }

            window.location.href = characterUrl;
        });

        @foreach($page->activeEffects as $effect)
        @if($effect->duration > 0)
        {{ $effect->isCurse ? 'addCurse' : 'addBlessing' }}(
            @js($effect->id),
            @js($effect->name),
            {{ $effect->duration }},
            @js($effect->image),
            @js($effect->description),
            {{ $effect->totalDuration }},
        );
        @endif
        @endforeach
    });

    // Оновити видимість секцій
    function updateSectionsVisibility() {
        const container = document.getElementById('effectsContainer');
        const blessingsSection = document.getElementById('blessingsSection');
        const cursesSection = document.getElementById('cursesSection');

        const hasBlessings = activeEffects.blessings.size > 0;
        const hasCurses = activeEffects.curses.size > 0;

        // Показуємо/ховаємо секції
        blessingsSection.style.display = hasBlessings ? 'block' : 'none';
        cursesSection.style.display = hasCurses ? 'block' : 'none';

        // Показуємо контейнер тільки якщо є хоча б один ефект
        container.style.display = (hasBlessings || hasCurses) ? 'block' : 'none';
    }

    function updateEffectElement(element, effect) {
        element.title = effect.name;
        element.querySelector('.effect-tooltip-name').textContent = effect.name;
        element.querySelector('.effect-tooltip-description').innerHTML = effect.description || @json(__('Активный эффект.'));

        const image = element.querySelector('.effect-icon img');
        const source = effect.image || '{{ asset('main/images/effects-unavailable.png') }}';

        element.classList.remove('effect-item-ready');
        image.style.display = '';
        image.alt = effect.name;

        if (image.src !== new URL(source, window.location.href).href) {
            image.src = source;
        } else if (image.complete) {
            image.style.display = image.naturalWidth > 0 ? '' : 'none';
            element.classList.add('effect-item-ready');
        }

        // Контент міг змінити розмір тултипа (HTML-опис) — перераховуємо
        // позицію, якщо курсор зараз над ефектом.
        if (element.matches(':hover')) {
            positionEffectTooltip(element);
        }
    }

    function upsertTimedEffect(id, name, duration, type, image = null, description = null, totalDuration = null) {
        if (!id || duration <= 0) return;

        const target = type === 'curse' ? activeEffects.curses : activeEffects.blessings;
        const endTime = Date.now() + (duration * 1000);
        // Повна тривалість для кільця: за замовчуванням свіжий ефект
        // (залишок дорівнює повній), з сервера приходить окремо.
        const total = totalDuration > 0 ? totalDuration * 1000 : duration * 1000;
        const existing = target.get(id);

        if (existing) {
            existing.name = name;
            existing.endTime = endTime;
            existing.duration = duration * 1000;
            existing.total = total;
            existing.image = image;
            existing.description = description;

            const element = document.querySelector(`[data-effect-id="${id}"]`);
            if (element) {
                updateEffectElement(element, existing);
            }

            return;
        }

        target.set(id, {
            id,
            name,
            endTime,
            duration: duration * 1000,
            total,
            image,
            description,
        });

        updateSectionsVisibility();
        type === 'curse' ? renderCurses() : renderBlessings();
        startEffectTimer(id, type);
    }

    // Додати благословення
    function addBlessing(id, name, duration, image = null, description = null, totalDuration = null) {
        upsertTimedEffect(id, name, duration, 'blessing', image, description, totalDuration);
    }

    // Додати прокляття
    function addCurse(id, name, duration, image = null, description = null, totalDuration = null) {
        upsertTimedEffect(id, name, duration, 'curse', image, description, totalDuration);
    }

    // Сервер присылает полный актуальный список. Между heartbeat таймеры
    // продолжают идти локально, а каждые 10 секунд состояние сверяется.
    function synchronizeEffects(effects) {
        const incomingBlessings = new Set();
        const incomingCurses = new Set();

        effects.forEach(effect => {
            if (!effect || effect.duration <= 0) return;

            const type = effect.is_curse ? 'curse' : 'blessing';
            const target = type === 'curse' ? activeEffects.curses : activeEffects.blessings;
            const incoming = type === 'curse' ? incomingCurses : incomingBlessings;
            const existing = target.get(effect.id);
            const durationMs = effect.duration * 1000;

            incoming.add(effect.id);

            if (existing) {
                existing.name = effect.name;
                existing.image = effect.image ?? null;
                existing.description = effect.description ?? null;

                const newTotal = effect.total_duration > 0 ? effect.total_duration * 1000 : durationMs;

                // Heartbeat присылает оставшееся, а не исходное время эффекта.
                // Не сбрасываем кольцо к 100% на каждом обновлении: продлеваем
                // клиентский таймер только если сервер действительно обновил эффект
                // (duration выросло). total — знаменатель процента заполнения кольца —
                // по той же причине может только расти, никогда не уменьшаться:
                // иначе временная просадка total (напр. applied_at сервера сдвинулся
                // вперёд без полного обновления expires_at) выглядит как кольцо,
                // которое само по себе заново "запустилось" с начала.
                const localRemainingMs = Math.max(0, existing.endTime - Date.now());
                if (durationMs > localRemainingMs + 1500) {
                    existing.endTime = Date.now() + durationMs;
                    existing.duration = durationMs;
                    existing.total = newTotal;
                } else if (newTotal > existing.total) {
                    existing.total = newTotal;
                }

                const element = document.querySelector(`[data-effect-id="${effect.id}"]`);
                if (element) {
                    updateEffectElement(element, existing);
                }

                return;
            }

            if (type === 'curse') {
                addCurse(effect.id, effect.name, effect.duration, effect.image ?? null, effect.description ?? null, effect.total_duration ?? null);
            } else {
                addBlessing(effect.id, effect.name, effect.duration, effect.image ?? null, effect.description ?? null, effect.total_duration ?? null);
            }
        });

        [
            [activeEffects.blessings, incomingBlessings],
            [activeEffects.curses, incomingCurses],
        ].forEach(([current, incoming]) => {
            current.forEach((effect, id) => {
                if (incoming.has(id)) return;

                current.delete(id);
                document.querySelector(`[data-effect-id="${id}"]`)?.remove();
            });
        });

        updateSectionsVisibility();
        renderBlessings();
        renderCurses();
    }

    // Видалити ефект
    function removeEffect(id, type) {
        const element = document.querySelector(`[data-effect-id="${id}"]`);

        if (element) {
            element.classList.add('removing');
            setTimeout(() => {
                element.remove();
            }, 300);

            setTimeout(() => {
                if (type === 'blessing') {
                    activeEffects.blessings.delete(id);
                } else {
                    activeEffects.curses.delete(id);
                }

                if (type === 'blessing') {
                    renderBlessings();
                } else {
                    renderCurses();
                }

                updateSectionsVisibility();
            }, 300);
        }
    }

    // Відрендерити благословення
    function renderBlessings() {
        const container = document.getElementById('blessingsList');
        const blessings = Array.from(activeEffects.blessings.values());

        // Додаємо нові елементи
        blessings.forEach(blessing => {
            if (!container.querySelector(`[data-effect-id="${blessing.id}"]:not(.removing)`)) {
                const element = createEffectElement(blessing);
                container.appendChild(element);
            }
        });
    }

    // Відрендерити прокляття
    function renderCurses() {
        const container = document.getElementById('cursesList');
        const curses = Array.from(activeEffects.curses.values());

        curses.forEach(curse => {
            if (!container.querySelector(`[data-effect-id="${curse.id}"]:not(.removing)`)) {
                const element = createEffectElement(curse);
                container.appendChild(element);
            }
        });
    }

    // Створити HTML елемент ефекту
    function formatEffectTime(s) {
        if (s >= 3600) return Math.floor(s / 3600) + gameTranslate('ч') + ' ' + Math.floor((s % 3600) / 60) + gameTranslate('м');
        if (s >= 60)   return Math.floor(s / 60) + gameTranslate('м') + ' ' + (s % 60) + gameTranslate('с');
        return s + gameTranslate('с');
    }

    function positionEffectTooltip(element) {
        const tooltip = element.querySelector('.effect-tooltip');
        if (!tooltip) return;

        const padding = 6;
        const gap = 7;

        // Межі блока ефектів: тултип не виходить за них ні ліворуч, ні праворуч,
        // замість цього звужується і росте по висоті.
        const block = element.closest('.effects-container') || document.getElementById('effectsContainer');
        const blockRect = block ? block.getBoundingClientRect() : null;
        const blockLeft = Math.max(padding, blockRect ? blockRect.left : padding);
        const blockRight = Math.min(window.innerWidth - padding, blockRect ? blockRect.right : window.innerWidth - padding);

        tooltip.style.maxWidth = '';
        const availWidth = blockRight - blockLeft - padding * 2;
        tooltip.style.maxWidth = `${Math.max(120, availWidth)}px`;

        const icon = element.getBoundingClientRect();
        const tooltipWidth = tooltip.offsetWidth;
        const tooltipHeight = tooltip.offsetHeight;

        // Клампимо в межі блока навіть якщо тултип ширший за нього.
        const maxLeft = Math.max(blockLeft, blockRight - tooltipWidth);
        const left = Math.min(
            Math.max(blockLeft, icon.left + (icon.width - tooltipWidth) / 2),
            maxLeft,
        );

        const maxTop = Math.max(padding, window.innerHeight - tooltipHeight - padding);
        let top = icon.top - tooltipHeight - gap >= padding
            ? icon.top - tooltipHeight - gap
            : icon.bottom + gap;

        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${Math.min(Math.max(padding, top), maxTop)}px`;
    }

    function createEffectElement(effect) {
        const div = document.createElement('div');
        div.className = 'effect-item';
        div.dataset.effectId = effect.id;
        div.tabIndex = 0;

        const timeline = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        timeline.setAttribute('class', 'effect-timeline');
        timeline.setAttribute('viewBox', '0 0 40 40');
        timeline.setAttribute('aria-hidden', 'true');
        timeline.innerHTML = '<rect class="effect-timeline-track" x="2" y="2" width="36" height="36" rx="5" pathLength="100"></rect><rect class="effect-timeline-progress" x="2" y="2" width="36" height="36" rx="5" pathLength="100" data-timeline-id="' + effect.id + '"></rect>';

        const icon = document.createElement('span');
        icon.className = 'effect-icon';
        const image = document.createElement('img');
        image.onload = () => div.classList.add('effect-item-ready');
        image.onerror = () => {
            image.style.display = 'none';
            div.classList.add('effect-item-ready');
        };
        icon.append(image);

        const tooltip = document.createElement('span');
        tooltip.className = 'effect-tooltip';
        tooltip.innerHTML = '<span class="effect-tooltip-name"></span><span class="effect-tooltip-description"></span><span class="effect-tooltip-duration" data-tooltip-duration-id="' + effect.id + '"></span>';

        div.append(timeline, icon, tooltip);
        updateEffectElement(div, effect);
        div.addEventListener('mouseenter', () => positionEffectTooltip(div));
        div.addEventListener('focusin', () => positionEffectTooltip(div));

        return div;
    }

    // Запустити таймер для ефекту
    function startEffectTimer(id, type) {
        const effect = type === 'blessing'
            ? activeEffects.blessings.get(id)
            : activeEffects.curses.get(id);

        if (!effect) return;

        const updateTimer = () => {
            const remaining = Math.max(0, Math.ceil((effect.endTime - Date.now()) / 1000));
            const timeline = document.querySelector(`[data-effect-id="${id}"] [data-timeline-id="${id}"]`);
            if (!timeline) return;

            const percent = effect.total > 0
                ? Math.max(0, Math.min(100, (effect.endTime - Date.now()) / effect.total * 100))
                : 0;
            timeline.style.strokeDasharray = '100 100';
            timeline.style.strokeDashoffset = String(percent - 100);

            const duration = document.querySelector(`[data-tooltip-duration-id="${id}"]`);
            if (duration) {
                duration.textContent = gameTranslate('Осталось:') + ' ' + formatEffectTime(remaining);
            }

            if (remaining <= 0) {
                removeEffect(id, type);
            } else {
                requestAnimationFrame(updateTimer);
            }
        };

        requestAnimationFrame(updateTimer);
    }

    // ============================================
    // END СИСТЕМА БЛАГОСЛОВЕНЬ ТА ПРОКЛЯТЬ
    // ============================================



    // Форматирование числа как format_money() на бекенде: пробел между разрядами, без дробной части.
    function formatMoney(value) {
        return Math.trunc(value).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    // Обработка полученных данных
    window.addEventListener('message', function(event) {
        if (event.origin !== window.location.origin) return;

        // console.log('Получены данные в character:', event.data);
        const { hp, mp, experience, lvl, blessing, curse, money, diamond, effects, appliedEffects, removedEffects } = event.data;

        if (hp !== undefined) {
            const hpBar = document.getElementById('hpBar');
            const hpText = document.getElementById('hpText');
            hpBar.style.width = ((hp.current / hp.max) * 100) + '%';
            hpText.textContent = `${hp.current} / ${hp.max}`;
        }

        if (mp !== undefined) {
            const manaBar = document.getElementById('manaBar');
            const manaText = document.getElementById('manaText');
            manaBar.style.width = ((mp.current / mp.max) * 100) + '%';
            manaText.textContent = `${mp.current} / ${mp.max}`;
        }

        if (money !== undefined) {
            const playerMoney = document.getElementById('playerMoney');
            playerMoney.textContent = formatMoney(money);
        }

        if (diamond !== undefined) {
            const playerDiamond = document.getElementById('playerDiamond');
            playerDiamond.textContent = formatMoney(diamond);
        }

        if (lvl !== undefined) {
            const levelElement = document.getElementById('playerLevel');
            const currentLevel = parseInt(levelElement.textContent);
            if (lvl > currentLevel) {
                levelUp(lvl);
                return;
            }
        }

        if (experience !== undefined) {
            const expBar = document.getElementById('expBar');
            const expPercentage = document.getElementById('expPercentage');

            expBar.style.width = experience + '%';
            expPercentage.textContent = experience + '%';
        }

        if (blessing !== undefined) {
            addBlessing(
                blessing.id,
                blessing.name,
                blessing.duration,
                blessing.image ?? null,
                blessing.description ?? null,
                blessing.total_duration ?? null,
            );
        }

        if (curse !== undefined) {
            addCurse(
                curse.id,
                curse.name,
                curse.duration,
                curse.image ?? null,
                curse.description ?? null,
                curse.total_duration ?? null,
            );
        }

        if (Array.isArray(appliedEffects)) {
            appliedEffects.forEach(effect => {
                if (!effect) return;

                if (effect.is_curse) {
                    addCurse(
                        effect.id,
                        effect.name,
                        effect.duration,
                        effect.image ?? null,
                        effect.description ?? null,
                        effect.total_duration ?? null,
                    );
                } else {
                    addBlessing(
                        effect.id,
                        effect.name,
                        effect.duration,
                        effect.image ?? null,
                        effect.description ?? null,
                        effect.total_duration ?? null,
                    );
                }
            });
        }

        if (Array.isArray(removedEffects)) {
            // Снимаем иконку сразу по ответу использования предмета, не
            // дожидаясь ближайшего heartbeat (см. RestoreLostExpStrategy).
            removedEffects.forEach(id => {
                if (!id) return;

                if (activeEffects.blessings.has(id)) {
                    removeEffect(id, 'blessing');
                } else if (activeEffects.curses.has(id)) {
                    removeEffect(id, 'curse');
                }
            });
        }

        if (Array.isArray(effects)) {
            synchronizeEffects(effects);
        }
    });
</script>

</body>
</html>
