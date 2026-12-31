// Общие таймеры страницы.
// everySecond — один setInterval на документ вместо своего у каждого отсчёта; в скрытой вкладке не тикает,
// а при возврате сразу догоняет (отсчёты считаются от дедлайна, поэтому пропуск тиков ничего не ломает).
// visiblePoll — опрос сервера, который не ходит в сеть из скрытой вкладки и при возврате сразу обновляет данные,
// если с прошлого запроса прошло больше интервала.

const subscribers = new Set();
let secondTimer = null;

// Через window, если он есть (в браузере это тот же таймер; тесты подменяют window.setInterval).
const timers = () => (typeof window !== 'undefined' && typeof window.setInterval === 'function' ? window : globalThis);

function isHidden() {
    return typeof document !== 'undefined' && document.hidden === true;
}

function runSecond() {
    if (isHidden()) return;
    subscribers.forEach((fn) => {
        try { fn(); } catch (error) { console.error(error); }
    });
}

if (typeof document !== 'undefined' && typeof document.addEventListener === 'function') {
    document.addEventListener('visibilitychange', () => { if (!isHidden()) runSecond(); });
}

/** @returns {() => void} отписка */
export function everySecond(fn) {
    subscribers.add(fn);
    secondTimer ??= timers().setInterval(runSecond, 1000);

    return () => {
        subscribers.delete(fn);
        if (subscribers.size === 0 && secondTimer !== null) {
            timers().clearInterval(secondTimer);
            secondTimer = null;
        }
    };
}

/** @returns {() => void} остановка опроса */
export function visiblePoll(fn, ms) {
    let lastRun = Date.now();
    const run = () => {
        if (isHidden()) return;
        lastRun = Date.now();
        fn();
    };
    const timer = timers().setInterval(run, ms);
    const onVisible = () => { if (!isHidden() && Date.now() - lastRun >= ms) run(); };
    const doc = typeof document !== 'undefined' ? document : null;
    doc?.addEventListener?.('visibilitychange', onVisible);

    return () => {
        timers().clearInterval(timer);
        doc?.removeEventListener?.('visibilitychange', onVisible);
    };
}
