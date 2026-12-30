{{-- Переходы, синхронизация состояния игрока и онлайна (Echo), очередь действий и атак. --}}
<script>
    function goTo(direction) {
        const directions = ['up', 'down', 'north', 'west', 'east', 'south'];

        if (!directions.includes(direction)) {
            console.error('Invalid direction:', direction);
            return;
        }

        const routes = {
            up: "{{ route('move-to', ['direction' => 'up']) }}",
            down: "{{ route('move-to', ['direction' => 'down']) }}",
            north: "{{ route('move-to', ['direction' => 'north']) }}",
            west: "{{ route('move-to', ['direction' => 'west']) }}",
            east: "{{ route('move-to', ['direction' => 'east']) }}",
            south: "{{ route('move-to', ['direction' => 'south']) }}",
        };

        return toLocation(routes[direction]);
    }

    // Начальное состояние отдано вместе со страницей; последующие обновления приходят по WebSocket.
    const userId = @js((int) (auth()->id() ?? 0));
    const userChannelName = 'App.Models.User.' + userId;
    let hasUnreadMail = @js((bool) ($hasUnreadMail ?? false));
    let mailboxChannel = null;

    function applyUnreadMailState(hasUnread) {
        hasUnreadMail = Boolean(hasUnread);
        const menuFrame = document.getElementById('menu-frame');
        menuFrame?.contentWindow?.blinkButton?.('post', hasUnreadMail);
    }

    function subscribeToMailboxUnread() {
        if (! window.Echo || userId <= 0 || mailboxChannel) return;

        mailboxChannel = window.Echo.private(userChannelName)
            .listen('.post.unread.updated', event => {
                applyUnreadMailState(event.has_unread);
                if (event.new_letter) window.GameAudio?.event('mail');
            });
    }

    // Регенерация и периодические эффекты обрабатываются серверным scheduler.
    // WebSocket доставляет готовое состояние во все игровые фреймы.
    const playerId = @js((int) (auth()->user()?->player_id ?? 0));
    const playerStateChannelName = 'player.' + playerId;
    const playerStateFallbackInterval = 30000;
    const playerPresenceInterval = 120000;
    const playerHeartbeatUrl = @json(route('player.heartbeat', [], false));
    let playerHeartbeatInFlight = false;
    let playerStateFallbackTimer = null;
    let playerPresenceTimer = null;
    let playerStateChannel = null;
    let onlinePresenceChannel = null;
    let onlinePresenceReady = false;
    let onlinePresenceLocationId = @js((int) (auth()->user()?->location_id ?? 0));
    const onlinePresenceUsers = new Map();
    const positionsUpdatedDuringSync = new Set();

    function applyPlayerState(state) {
        if (!state) return;

        const message = {
            type: 'playerState',
            hp: state.hp,
            mp: state.mp,
            effects: state.effects,
            effectDamage: state.effect_damage,
            serverTime: state.server_time,
        };

        sendToFrame('character-frame', message, window.location.origin);
        updateLockpickingHealthWarning(state.hp);
        const gameFrame = document.getElementById('game-frame');
        gameFrame?.contentWindow?.postMessage(message, window.location.origin);

        if (state.detention_url) {
            const isMapOverview = gameFrame?.contentWindow?.location.href.includes(@js(route('maps')));
            if (gameFrame?.contentWindow && !isMapOverview && !gameFrame.contentWindow.location.href.includes(state.detention_url)) {
                gameFrame.contentWindow.location.replace(state.detention_url);
            }
        } else if (state.prison_released_url) {
            gameFrame?.contentWindow?.location.replace(state.prison_released_url);
        }

        if (state.dead && state.death_url && gameFrame?.contentWindow) {
            if (state.death_message) {
                showErrorIframe(state.death_message);
            }

            gameFrame.contentWindow.location.replace(state.death_url);
        }
    }

    async function syncPlayerState() {
        if (playerHeartbeatInFlight) return;

        playerHeartbeatInFlight = true;

        try {
            const response = await GameActionRequest.request(playerHeartbeatUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!response.ok) return;

            applyPlayerState(await response.json());
        } catch (error) {
            // WebSocket или следующий fallback-запрос восстановит состояние.
        } finally {
            playerHeartbeatInFlight = false;
        }
    }

    function startPlayerStateFallback() {
        if (playerStateFallbackTimer !== null) return;
        playerStateFallbackTimer = window.setInterval(syncPlayerState, playerStateFallbackInterval);
    }

    function stopPlayerStateFallback() {
        if (playerStateFallbackTimer === null) return;
        window.clearInterval(playerStateFallbackTimer);
        playerStateFallbackTimer = null;
    }

    function sendPlayerPresence() {
        if (!playerStateChannel) return;
        playerStateChannel.whisper('player-presence', {sent_at: Date.now()});
        syncPublicOnlineCount();
    }

    function startPlayerPresence() {
        if (playerPresenceTimer !== null) return;
        sendPlayerPresence();
        playerPresenceTimer = window.setInterval(sendPlayerPresence, playerPresenceInterval);
    }

    function stopPlayerPresence() {
        if (playerPresenceTimer === null) return;
        window.clearInterval(playerPresenceTimer);
        playerPresenceTimer = null;
    }

    function subscribeToPlayerState() {
        if (!window.Echo || playerId <= 0) {
            startPlayerStateFallback();
            return;
        }

        playerStateChannel = window.Echo.private(playerStateChannelName)
            .listen('.player.state.updated', function (event) {
                applyPlayerState(event.state);
            })
            .subscribed(function () {
                startPlayerPresence();
            });

        const connection = window.Echo.connector?.pusher?.connection;
        if (!connection) {
            startPlayerStateFallback();
            return;
        }

        connection.bind('connected', function () {
            stopPlayerStateFallback();
            syncPlayerState();
        });
        connection.bind('disconnected', function () {
            stopPlayerPresence();
            startPlayerStateFallback();
        });
        connection.bind('unavailable', function () {
            stopPlayerPresence();
            startPlayerStateFallback();
        });
        connection.bind('failed', function () {
            stopPlayerPresence();
            startPlayerStateFallback();
        });

        if (connection.state === 'connected') {
            stopPlayerStateFallback();
        } else {
            startPlayerStateFallback();
        }
    }

    function normalizeOnlineUser(user) {
        if (!user || Number(user.id) <= 0) return null;

        return {
            id: Number(user.id),
            name: String(user.name || ''),
            lvl: Number(user.lvl || 0),
            location_id: Number(user.location_id || 0),
            location_scope: user.location_scope ?? null,
            time: String(user.time || ''),
            last_online_at: user.last_online_at ?? user.lastOnlineAt ?? null,
            is_online: true,
            clan_id: user.clan_id ? Number(user.clan_id) : null,
            clan_name: user.clan_name || null,
            clan_icon: user.clan_icon || null,
            chat_mute_title: user.chat_mute_title || null,
            chat_mute_expires_at: user.chat_mute_expires_at || null,
            is_detained: user.is_detained === true,
            detention_release_at: user.detention_release_at || null,
            injury_expires_at: user.injury_expires_at || null,
            afk_since: user.afk_since || null,
            afk_message: user.afk_message || null,
            info_url: user.info_url || ('{{ url('/info/u') }}/' + Number(user.id)),
        };
    }

    const onlinePresenceSubscribers = new Set();

    function sendOnlinePresenceSnapshot(targetWindow = null) {
        if (!onlinePresenceReady) return;

        const users = Array.from(onlinePresenceUsers.values())
            .sort((left, right) => left.name.localeCompare(right.name, 'ru'));
        const message = {
            type: 'onlinePresenceSnapshot',
            count: users.length,
            viewerLocationId: onlinePresenceLocationId,
            users,
        };

        if (targetWindow) {
            targetWindow.postMessage(message, window.location.origin);
            return;
        }

        try {
            const chatFrame = document.getElementById('chat-frame');
            const whoFrame = chatFrame?.contentDocument?.getElementById('who-frame');
            if (whoFrame?.contentWindow && !onlinePresenceSubscribers.has(whoFrame.contentWindow)) {
                whoFrame.contentWindow.postMessage(message, window.location.origin);
            }
        } catch (error) {
            // Фрейм списка ещё не загрузился; он запросит снимок после загрузки.
        }

        // Окна, запросившие снимок (боковая карта — resources/js/map-frame), получают и все обновления.
        onlinePresenceSubscribers.forEach(function (subscriber) {
            try {
                if (subscriber.closed) {
                    onlinePresenceSubscribers.delete(subscriber);
                    return;
                }
                subscriber.postMessage(message, window.location.origin);
            } catch (error) {
                onlinePresenceSubscribers.delete(subscriber);
            }
        });
    }

    function syncPublicOnlineCount() {
        if (!onlinePresenceReady || !onlinePresenceChannel || onlinePresenceUsers.size === 0) return;

        const leaderId = Math.min(...onlinePresenceUsers.keys());
        if (Number(userId) === leaderId) {
            onlinePresenceChannel.whisper('online-count-sync', {});
        }
    }

    function applyOnlineLocation(event) {
        const movedId = Number(event.user_id);
        const locationId = Number(event.location_id);
        const onlineUser = onlinePresenceUsers.get(movedId);
        if (!onlineUser) return;

        onlineUser.location_id = locationId;
        if (Number(event.lvl) > 0) onlineUser.lvl = Number(event.lvl);
        onlineUser.location_scope = event.location_scope ?? null;
        if (movedId === Number(userId) && locationId > 0) onlinePresenceLocationId = locationId;
    }

    function subscribeToOnlinePresence() {
        if (!window.Echo || userId <= 0 || onlinePresenceChannel) return;

        const connection = window.Echo.connector?.pusher?.connection;
        connection?.bind('state_change', function ({ current }) {
            if (current !== 'connected' && onlinePresenceReady) {
                onlinePresenceUsers.clear();
                sendOnlinePresenceSnapshot();
                onlinePresenceReady = false;
            }
        });

        onlinePresenceChannel = window.Echo.join('online')
            .here(function (users) {
                onlinePresenceReady = false;
                onlinePresenceUsers.clear();
                positionsUpdatedDuringSync.clear();
                users.forEach(function (user) {
                    const normalized = normalizeOnlineUser(user);
                    if (normalized) onlinePresenceUsers.set(normalized.id, normalized);
                });
                onlinePresenceChannel.whisper('online-location-sync', {});
            })
            .joining(function (user) {
                const normalized = normalizeOnlineUser(user);
                if (normalized) {
                    onlinePresenceUsers.set(normalized.id, normalized);
                    if (!onlinePresenceReady) positionsUpdatedDuringSync.add(normalized.id);
                }
                sendOnlinePresenceSnapshot();
                syncPublicOnlineCount();
            })
            .leaving(function (user) {
                onlinePresenceUsers.delete(Number(user.id));
                sendOnlinePresenceSnapshot();
                syncPublicOnlineCount();
            })
            .listen('.online.player.moved', function (event) {
                if (!onlinePresenceReady) positionsUpdatedDuringSync.add(Number(event.user_id));
                applyOnlineLocation(event);
                sendOnlinePresenceSnapshot();
            })
            .listen('.online.locations.snapshot', function (event) {
                if (onlinePresenceReady || !Array.isArray(event.locations)) return;
                for (const location of event.locations) {
                    if (!positionsUpdatedDuringSync.has(Number(location.user_id))) applyOnlineLocation(location);
                }
                positionsUpdatedDuringSync.clear();
                onlinePresenceReady = true;
                sendOnlinePresenceSnapshot();
                syncPublicOnlineCount();
            })
            .listen('.communication.mute.changed', function (event) {
                const onlineUser = onlinePresenceUsers.get(Number(event.user_id));
                if (!onlineUser) return;

                onlineUser.chat_mute_title = event.chat_mute_title || null;
                onlineUser.chat_mute_expires_at = event.chat_mute_expires_at || null;
                onlinePresenceUsers.set(Number(event.user_id), onlineUser);
                sendOnlinePresenceSnapshot();
            })
            .listen('.chat.afk.changed', function (event) {
                const onlineUser = onlinePresenceUsers.get(Number(event.user_id));
                if (onlineUser) {
                    onlineUser.afk_since = event.afk_since || null;
                    onlineUser.afk_message = event.afk_message || null;
                    onlinePresenceUsers.set(Number(event.user_id), onlineUser);
                    sendOnlinePresenceSnapshot();
                }
                // Своё АФК (вкл. автоотключение при действии) — синхронизируем кнопку в чате.
                if (Number(event.user_id) === Number(window.chatAfkViewerId)) {
                    window.syncChatAfkState?.({ enabled: !!event.afk_since, message: event.afk_message || null });
                }
            })
            .listen('.online.player.status.changed', function (event) {
                const onlineUser = onlinePresenceUsers.get(Number(event.user_id));
                if (!onlineUser) return;

                if (Number(event.lvl) > 0) onlineUser.lvl = Number(event.lvl);
                if ('clan_id' in event) {
                    onlineUser.clan_id = event.clan_id ? Number(event.clan_id) : null;
                    onlineUser.clan_name = event.clan_name || null;
                    onlineUser.clan_icon = event.clan_icon || null;
                }
                if (typeof event.is_detained === 'boolean') {
                    onlineUser.is_detained = event.is_detained;
                    onlineUser.detention_release_at = event.detention_release_at || null;
                }
                if (event.injury_expires_at && (!onlineUser.injury_expires_at
                    || Date.parse(event.injury_expires_at) > Date.parse(onlineUser.injury_expires_at))) {
                    onlineUser.injury_expires_at = event.injury_expires_at;
                }
                sendOnlinePresenceSnapshot();
            });
    }

    function refreshOnlinePresenceLocation(locationId) {
        const nextLocationId = Number(locationId || 0);
        if (nextLocationId <= 0 || nextLocationId === onlinePresenceLocationId) return;

        onlinePresenceLocationId = nextLocationId;
        sendOnlinePresenceSnapshot();
    }

    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin || !event.data) return;

        if (event.data.type === 'requestOnlinePresence') {
            if (event.source) onlinePresenceSubscribers.add(event.source);
            sendOnlinePresenceSnapshot(event.source);
        } else if (event.data.type === 'playerLocationChanged') {
            refreshOnlinePresenceLocation(event.data.locationId);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const menuFrame = document.getElementById('menu-frame');
        menuFrame?.addEventListener('load', () => applyUnreadMailState(hasUnreadMail));
        applyUnreadMailState(hasUnreadMail);
        subscribeToMailboxUnread();
        syncPlayerState();
        subscribeToPlayerState();
        subscribeToOnlinePresence();
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) syncPlayerState();
    });
    window.addEventListener('pagehide', function () {
        stopPlayerPresence();
        if (window.Echo && playerId > 0) window.Echo.leave(playerStateChannelName);
        if (window.Echo && onlinePresenceChannel) window.Echo.leave('online');
    });

    function attackMonster(id, monsterId, action) {
        let target = null;
        let gameWindow = null;
        try {
            gameWindow = document.getElementById('game-frame')?.contentWindow;
            target = gameWindow?.battleTarget ?? null;
            if (typeof gameWindow?.submitBattleAttack === 'function') {
                return gameWindow.submitBattleAttack(id, monsterId, action);
            }
        } catch (e) {}

        let routeTemplate = target?.attackUrlTemplate || "{{ route('fight.attack', ['id' => ':id', 'monsterId' => ':monsterId', 'action' => ':action']) }}";
        if (target?.attackUrlTemplate) {
            routeTemplate = routeTemplate.replace('__MONSTER__', monsterId).replace('__ACTION__', action);
        } else {
            routeTemplate = routeTemplate.replace(':id', id).replace(':monsterId', monsterId).replace(':action', action);
        }

        return toLocation(routeTemplate);
    }

    function navigateGameAction(url) {
        if (!toLocation(url)) return false;

        startCooldown();

        return false;
    }

    // Глобальні змінні в головному вікні (parent)
    if (typeof parent.isCooldown === 'undefined') {
        parent.isCooldown = false;
    }
    if (typeof parent.cooldownDuration === 'undefined') {
        parent.cooldownDuration = 1200;
    }
    parent.actionRequestLockedUntil = parent.actionRequestLockedUntil || 0;

    parent.pendingAction = null;

    function queueAction(fn) {
        if (!parent.isCooldown) {
            fn();
        } else {
            parent.pendingAction = fn;
        }
    }

    /**
     * Доступно ли направление на локации, которая открыта в игровом фрейме
     * ПРЯМО СЕЙЧАС. Вызывается в момент запуска отложенного перехода, поэтому
     * читает уже новую локацию, а не ту, где игрок нажал клавишу.
     */
    function isMoveAvailable(direction) {
        try {
            const moves = document.getElementById('game-frame')?.contentWindow?.availableMoves;

            // Во фрейме открыта не локация (магазин, кузня и т.п.) — не мешаем.
            return Array.isArray(moves) ? moves.includes(direction) : true;
        } catch (e) {
            return true;
        }
    }

    /**
     * Кулдаун может кончиться раньше, чем догрузится новая локация: тогда
     * availableMoves ещё от старой страницы. Ждём загрузку фрейма, но не
     * дольше страховочного таймаута.
     */
    function whenGameFrameReady(callback) {
        const frame = document.getElementById('game-frame');
        if (!frame) return callback();

        let done = false;
        let timer = null;
        const run = () => {
            if (done) return;
            done = true;
            clearTimeout(timer);
            frame.removeEventListener('load', run);
            callback();
        };

        try {
            if (frame.contentDocument?.readyState === 'complete') return run();
        } catch (e) {
            return run();
        }

        frame.addEventListener('load', run);
        timer = setTimeout(run, 2000);
    }

    /**
     * Переход с учётом кулдауна. Отложенный переход проверяет направление
     * повторно: если на новой локации такого выхода нет — молча отменяем,
     * вместо перехода с ошибкой «невозможно перейти».
     */
    // «Догонка» перехода — настройка игрока catch_up_actions (по умолчанию выключена). Выключена: пока идёт кулдаун,
    // нажатие (или зажатая клавиша) не откладывается и не срабатывает после его окончания — оно игнорируется.
    const MOVE_CATCH_UP_ENABLED = Boolean((window.gameSettings || {}).catch_up_actions);

    function queueMove(direction) {
        if (!MOVE_CATCH_UP_ENABLED && parent.isCooldown) return;

        parent.queueAction(() => {
            whenGameFrameReady(() => {
                if (!isMoveAvailable(direction)) return;

                if (parent.goTo(direction) !== false) {
                    // Погода (метель/попутный ветер) меняет длительность только перехода, не атаки
                    parent.startCooldown(parent.moveCooldownDuration || null);
                }
            });
        });
    }

    /**
     * Атака с учётом кулдауна. Цель берётся из боевой страницы, открытой во
     * фрейме ПРЯМО СЕЙЧАС: отложенный удар срабатывает уже в другом раунде,
     * где id монстра может быть другим, а бой — вообще закончиться.
     */
    function queueAttack(action) {
        parent.queueAction(() => {
            whenGameFrameReady(() => {
                let target = null;
                try {
                    target = document.getElementById('game-frame')?.contentWindow?.battleTarget ?? null;
                } catch (e) {
                    return;
                }

                // Бой уже не идёт (монстр убит, побег, смерть) — молча отменяем.
                if (!target) return;

                if (parent.attackMonster(target.battleId, target.monsterId, action) !== false) {
                    parent.startCooldown();
                }
            });
        });
    }

    function startCooldown(durationMs = null) {
        const duration = durationMs > 0 ? durationMs : parent.cooldownDuration;
        const heroFrame = document.getElementById('character-frame');
        if (!heroFrame) return console.error('Iframe #character-frame не знайдено');

        const heroWindow = heroFrame.contentWindow;
        if (!heroWindow || !heroWindow.document) return console.error('Не вдалося отримати hero iframe');

        const heroDocument = heroWindow.document;
        const cooldownBar = heroDocument.getElementById('cooldownBar');

        if (!cooldownBar) return console.error('Не знайдено елемент cooldownBar');

        // Новая задержка заменяет текущую: таймеры прежней (например, короткой от клика по переходу,
        // который закончился увязанием в трясине) уже не снимают блокировку.
        const generation = parent.cooldownGeneration = (parent.cooldownGeneration || 0) + 1;

        parent.isCooldown = true;
        parent.window.dispatchEvent(new CustomEvent('cooldown:start'));

        cooldownBar.classList.remove('filling');
        cooldownBar.style.transition = 'none';
        cooldownBar.style.width = '0%';

        setTimeout(() => {
            if (generation !== parent.cooldownGeneration) return;
            cooldownBar.style.transition = `width ${duration}ms linear`;
            cooldownBar.classList.add('filling');
            cooldownBar.style.width = '100%';

            setTimeout(() => {
                if (generation !== parent.cooldownGeneration) return;
                parent.isCooldown = false;
                parent.window.dispatchEvent(new CustomEvent('cooldown:end'));

                if (parent.pendingAction) {
                    const action = parent.pendingAction;
                    parent.pendingAction = null;
                    action();
                }
            }, duration);
        }, 50);

        return parent.isCooldown;
    }


    function sendToFrame(frameIdOrName, data, origin = '*') {
        try {
            const topWin = window.top;
            if (!topWin || !topWin.document) {
                console.error('❌ Нет доступа к top окну');
                return false;
            }

            // 1️⃣ Поиск iframe в top
            let frame =
                topWin.document.getElementById(frameIdOrName) ||
                topWin.frames[frameIdOrName];

            if (frame && frame.contentWindow) {
                frame.contentWindow.postMessage(data, origin);
                return true;
            }

            // 2️⃣ Поиск iframe внутри interface-frame
            const interfaceFrame = topWin.document.getElementById('interface-frame');
            if (interfaceFrame && interfaceFrame.contentWindow) {
                const interfaceDoc =
                    interfaceFrame.contentDocument ||
                    interfaceFrame.contentWindow.document;

                console.log(interfaceDoc);

                // по id
                frame = interfaceDoc.getElementById(frameIdOrName);

                if (frame && frame.contentWindow) {
                    frame.contentWindow.postMessage(data, origin);
                    return true;
                }

                // по name
                frame = interfaceFrame.contentWindow.frames[frameIdOrName];
                if (frame) {
                    frame.postMessage(data, origin);
                    return true;
                }
            }

            // The sidebar map may be disabled in the player's settings.
            if (frameIdOrName === 'map-frame') return false;
            console.error(`❌ iframe "${frameIdOrName}" не найден`);
            return false;

        } catch (err) {
            console.error('⚠️ Ошибка при sendToFrame:', err);
            return false;
        }
    }

    const currentLocationId = {{ auth()->user()->location_id }};
    sendToFrame('map-frame', { currentLocationId });
</script>
