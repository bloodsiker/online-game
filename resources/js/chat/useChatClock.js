import { onBeforeUnmount, onMounted, ref } from 'vue';

// Игровые часы: серверное время + прошедшее локальное время, тикают ровно на смене секунды.
export function useChatClock({ serverTimeMs, timezone }) {
    const formatter = new Intl.DateTimeFormat('en-GB', {
        timeZone: timezone, hourCycle: 'h23', hour: '2-digit', minute: '2-digit', second: '2-digit',
    });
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

    function onVisibilityChange() {
        if (!document.hidden) tick();
    }

    tick();
    onMounted(() => document.addEventListener('visibilitychange', onVisibilityChange));
    onBeforeUnmount(() => {
        window.clearTimeout(timer);
        document.removeEventListener('visibilitychange', onVisibilityChange);
    });

    return { text, sync };
}
