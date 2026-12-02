import { onBeforeUnmount, onMounted, ref } from 'vue';

// Игровые часы: серверное время + прошедшее локальное время, тикают ровно на смене секунды.
export function useChatClock({ serverTimeMs, timezone }) {
    let formatter = createFormatter(timezone);
    const text = ref('');
    let baseServerMs = serverTimeMs;
    let baseClientMs = performance.now();
    let timer = null;

    function tick() {
        window.clearTimeout(timer);
        const estimatedMs = baseServerMs + (performance.now() - baseClientMs);
        text.value = formatter.format(estimatedMs);
        timer = window.setTimeout(tick, 1000 - estimatedMs % 1000);
    }

    function sync(nextServerTimeMs) {
        if (!Number.isFinite(nextServerTimeMs)) return;
        baseServerMs = nextServerTimeMs;
        baseClientMs = performance.now();
        tick();
    }

    function setTimezone(nextTimezone) {
        try {
            formatter = createFormatter(nextTimezone);
            tick();
        } catch {
            // Ignore invalid timezone values; the server validates persisted settings.
        }
    }

    function createFormatter(timeZone) {
        const offset = /^([+-])(\d{2}):(\d{2})$/.exec(timeZone);
        if (offset) {
            const minutes = (Number(offset[2]) * 60 + Number(offset[3])) * (offset[1] === '-' ? -1 : 1);
            const utcFormatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'UTC', hourCycle: 'h23', hour: '2-digit', minute: '2-digit', second: '2-digit',
            });

            return { format: value => utcFormatter.format(Number(value) + minutes * 60_000) };
        }

        return new Intl.DateTimeFormat('en-GB', {
            timeZone, hourCycle: 'h23', hour: '2-digit', minute: '2-digit', second: '2-digit',
        });
    }

    function onVisibilityChange() {
        if (!document.hidden) tick();
    }

    tick();
    onMounted(() => document.addEventListener('visibilitychange', onVisibilityChange));
    onBeforeUnmount(() => {
        window.clearTimeout(timer);
        document.removeEventListener('visibilitychange', onVisibilityChange);
    });

    return { text, sync, setTimezone };
}
