const context = document.getElementById('location-context');
let disposeWidgets;

export function updateContext(html, arrivalUrl) {
    disposeWidgets?.();
    if (typeof html === 'string') {
        // The same-origin response renders the same Blade partial as the initial page.
        context.innerHTML = html;
    }

    const weather = context.querySelector('[data-location-cooldown]');
    parent.moveCooldownDuration = Number(weather?.dataset.locationCooldown) || null;
    window.WeatherFx?.start(weather?.dataset.weatherEffect || null);

    const trade = context.querySelector('#location-trade-return');
    const tradeTimer = trade
        ? setTimeout(() => trade.remove(), Math.max(0, Date.parse(trade.dataset.expiresAt) - Date.now()))
        : null;

    const dungeon = context.querySelector('#dungeon-timer-loc');
    let dungeonTimer;
    if (dungeon) {
        const tick = () => {
            const left = Math.max(0, Number(dungeon.dataset.expiresAt) - Math.floor(Date.now() / 1000));
            dungeon.textContent = [Math.floor(left / 60), left % 60].map(n => String(n).padStart(2, '0')).join(':');
            if (!left) {
                clearInterval(dungeonTimer);
                window.location.replace(arrivalUrl);
            }
        };
        dungeonTimer = setInterval(tick, 1000);
        tick();
    }

    const treasure = context.querySelector('[data-treasure-search]');
    const disposeTreasure = treasure && window.initTreasureSearch?.(treasure);
    disposeWidgets = () => {
        clearTimeout(tradeTimer);
        clearInterval(dungeonTimer);
        disposeTreasure?.();
    };
}

export function publishLocation({ locationId, users, playerFrame }, origin = window.location.origin) {
    parent.sendToFrame?.('map-frame', { currentLocationId: locationId }, origin);
    window.top.postMessage({ type: 'playerLocationChanged', locationId }, origin);

    const who = parent.document.getElementById('chat-frame')?.contentDocument?.getElementById('who-frame');
    who?.contentWindow?.postMessage({ type: 'locationUsers', locationId, users }, origin);

    const { hpCurrent, hpMax, mpCurrent, mpMax, experience, level } = playerFrame;
    parent.sendToFrame?.('character-frame', {
        hp: { current: hpCurrent, max: hpMax },
        mp: { current: mpCurrent, max: mpMax },
        experience,
        lvl: level,
    }, origin);
}
