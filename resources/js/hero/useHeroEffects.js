import { computed, onBeforeUnmount, reactive, ref } from 'vue';

// Благословения и проклятия героя. Таймеры идут локально, сервер (heartbeat, ответы действий)
// присылает полный список или отдельные эффекты; кольцо показывает долю оставшегося времени.
const REMOVE_ANIMATION_MS = 300;

export function useHeroEffects() {
    /** id → { id, type, name, image, description, endTime, total, removing } */
    const effects = reactive(new Map());
    const now = ref(Date.now());
    let frame = 0;

    const list = (type) => computed(() => [...effects.values()].filter((effect) => effect.type === type));
    const blessings = list('blessing');
    const curses = list('curse');

    function tick() {
        now.value = Date.now();
        effects.forEach((effect) => {
            if (!effect.removing && effect.endTime <= now.value) remove(effect.id);
        });
        frame = effects.size ? requestAnimationFrame(tick) : 0;
    }

    function ensureTicking() {
        if (!frame && effects.size) frame = requestAnimationFrame(tick);
    }

    /** Новый эффект или продление/обновление существующего (как addBlessing/addCurse раньше). */
    function upsert(raw) {
        if (!raw?.id || raw.duration <= 0) return;
        const durationMs = raw.duration * 1000;
        const total = raw.total_duration > 0 ? raw.total_duration * 1000 : durationMs;
        const existing = effects.get(raw.id);
        if (existing && !existing.removing) {
            Object.assign(existing, { name: raw.name, image: raw.image ?? null, description: raw.description ?? null, endTime: Date.now() + durationMs, total });
            return;
        }
        effects.set(raw.id, {
            id: raw.id, type: raw.is_curse ? 'curse' : 'blessing', name: raw.name,
            image: raw.image ?? null, description: raw.description ?? null,
            endTime: Date.now() + durationMs, total, removing: false,
        });
        ensureTicking();
    }

    /**
     * Полный актуальный список с сервера. Heartbeat присылает оставшееся время, а не исходное:
     * таймер продлеваем, только если сервер реально обновил эффект, а знаменатель кольца (total)
     * только растёт — иначе кольцо «перезапускалось» бы на каждом обновлении.
     */
    function synchronize(list) {
        const incoming = new Set();
        list.forEach((raw) => {
            if (!raw || raw.duration <= 0) return;
            incoming.add(raw.id);
            const existing = effects.get(raw.id);
            if (!existing || existing.removing) {
                upsert(raw);
                return;
            }
            const durationMs = raw.duration * 1000;
            const total = raw.total_duration > 0 ? raw.total_duration * 1000 : durationMs;
            Object.assign(existing, { name: raw.name, image: raw.image ?? null, description: raw.description ?? null });
            if (durationMs > Math.max(0, existing.endTime - Date.now()) + 1500) {
                existing.endTime = Date.now() + durationMs;
                existing.total = total;
            } else if (total > existing.total) {
                existing.total = total;
            }
        });
        [...effects.keys()].forEach((id) => {
            if (!incoming.has(id)) effects.delete(id);
        });
    }

    function remove(id) {
        const effect = effects.get(id);
        if (!effect || effect.removing) return;
        effect.removing = true;
        setTimeout(() => {
            if (effects.get(id) === effect) effects.delete(id);
        }, REMOVE_ANIMATION_MS);
    }

    /** Доля оставшегося времени, 0–100. */
    const percentLeft = (effect) => (effect.total > 0
        ? Math.max(0, Math.min(100, (effect.endTime - now.value) / effect.total * 100)) : 0);
    const secondsLeft = (effect) => Math.max(0, Math.ceil((effect.endTime - now.value) / 1000));

    onBeforeUnmount(() => cancelAnimationFrame(frame));

    return { effects, blessings, curses, upsert, synchronize, remove, percentLeft, secondsLeft };
}
