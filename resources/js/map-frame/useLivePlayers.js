import { reactive, ref } from 'vue';

// Другие игроки онлайн на карте. Данные — снимок presence-канала `online` из оболочки игры:
// при переходе игрок выходит из канала и тут же входит с новой локацией, оболочка рассылает новый снимок.
const GROUPS = ['enemy', 'clan', 'friend', 'other']; // по убыванию важности
const LEAVE_GRACE_MS = 2500;
export const WALK_MS = 800;

export function useLivePlayers({ viewerId, relations, labels, locale, cellCenter, hasCell }) {
    const friends = new Set(relations.friends);
    const enemies = new Set(relations.enemies);
    const players = new Map();
    const leaving = new Map();
    const inTransit = new Set(); // пока кольцо едет, игрок не учитывается ни в старой, ни в новой клетке

    /** Клетка → { count, title, group } для счётчика z{id}. */
    const counters = ref(new Map());
    /** Кольца в пути: { key, group, x, y }. */
    const walkers = reactive([]);
    let walkerKey = 0;

    function group(player) {
        if (enemies.has(player.id)) return 'enemy';
        if (relations.clan_id && player.clan === relations.clan_id) return 'clan';
        if (friends.has(player.id)) return 'friend';
        return 'other';
    }

    function render() {
        const byLocation = new Map();
        players.forEach((player) => {
            if (player.id === viewerId || inTransit.has(player.id) || !hasCell(player.loc)) return;
            if (!byLocation.has(player.loc)) byLocation.set(player.loc, []);
            byLocation.get(player.loc).push(player);
        });

        const next = new Map();
        byLocation.forEach((list, loc) => {
            list.sort((a, b) => a.name.localeCompare(b.name, locale));
            next.set(loc, {
                count: Math.min(list.length, 99999),
                title: list.map((p) => `${p.name} [${p.lvl}]${labels[group(p)] ? ` — ${labels[group(p)]}` : ''}`).join('\n'),
                group: GROUPS.find((name) => list.some((p) => group(p) === name)),
            });
        });
        counters.value = next;
    }

    function walk(player, from, to) {
        const a = cellCenter(from);
        const b = cellCenter(to);
        if (!a || !b || player.id === viewerId) return;

        const walker = reactive({ key: ++walkerKey, group: group(player), x: a.x - 16, y: a.y - 16 });
        walkers.push(walker);
        inTransit.add(player.id);
        // Два кадра: сначала кольцо встаёт в старую клетку, затем transition везёт его в новую.
        requestAnimationFrame(() => requestAnimationFrame(() => {
            walker.x = b.x - 16;
            walker.y = b.y - 16;
        }));
        setTimeout(() => {
            inTransit.delete(player.id);
            walkers.splice(walkers.indexOf(walker), 1);
            render();
        }, WALK_MS);
    }

    function applySnapshot(users) {
        const seen = new Set();
        users.forEach((user) => {
            const id = Number(user.id);
            const loc = Number(user.location_id || 0);
            if (id <= 0 || loc <= 0) return;
            seen.add(id);

            const previous = players.get(id);
            if (leaving.has(id)) {
                clearTimeout(leaving.get(id));
                leaving.delete(id);
            }
            if (previous && previous.loc !== loc) walk(previous, previous.loc, loc);
            players.set(id, { id, name: String(user.name || ''), lvl: Number(user.lvl || 0), loc, clan: user.clan_id ? Number(user.clan_id) : null });
        });

        // Пропавших убираем с задержкой: переход — это выход и тут же вход в канал с новой локацией.
        players.forEach((player, id) => {
            if (seen.has(id) || leaving.has(id)) return;
            leaving.set(id, setTimeout(() => {
                leaving.delete(id);
                players.delete(id);
                render();
            }, LEAVE_GRACE_MS));
        });
        render();
    }

    function clear() {
        leaving.forEach((timer) => clearTimeout(timer));
        leaving.clear();
        players.clear();
        render();
    }

    return { counters, walkers, applySnapshot, clear };
}
