const formatters = new Map();

// Keep the full UTC instant: the offset of an IANA zone depends on the date (DST).
export function formatWhoTime(lastOnlineAt, timezone = 'UTC', fallback = '--:--') {
    if (!lastOnlineAt) return fallback;
    const instant = Date.parse(lastOnlineAt);
    if (!Number.isFinite(instant)) return fallback;

    if (!formatters.has(timezone)) {
        const fixed = /^([+-])(\d{2}):(\d{2})$/.exec(timezone);
        const offset = fixed ? (Number(fixed[2]) * 60 + Number(fixed[3])) * (fixed[1] === '-' ? -1 : 1) : 0;
        let formatter;
        try {
            formatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: fixed ? 'UTC' : timezone, hourCycle: 'h23', hour: '2-digit', minute: '2-digit',
            });
        } catch {
            formatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'UTC', hourCycle: 'h23', hour: '2-digit', minute: '2-digit',
            });
        }
        formatters.set(timezone, { formatter, offset });
    }
    const { formatter, offset } = formatters.get(timezone);
    return formatter.format(instant + offset * 60_000);
}
