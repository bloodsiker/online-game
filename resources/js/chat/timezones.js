function offsetMinutes(timezone, date) {
    const fixed = /^([+-])(\d{2}):(\d{2})$/.exec(timezone);
    if (fixed) {
        const minutes = Number(fixed[2]) * 60 + Number(fixed[3]);
        return fixed[1] === '-' ? -minutes : minutes;
    }

    let label = 'GMT';
    try {
        label = new Intl.DateTimeFormat('en', {
            timeZone: timezone,
            timeZoneName: 'longOffset',
        }).formatToParts(date).find(part => part.type === 'timeZoneName')?.value ?? 'GMT';
    } catch {
        return 0;
    }
    const match = /^GMT(?:(\+|−|-)(\d{1,2})(?::(\d{2}))?)?$/.exec(label);
    if (!match) return 0;

    const minutes = Number(match[2] || 0) * 60 + Number(match[3] || 0);
    return match[1] === '-' || match[1] === '−' ? -minutes : minutes;
}

function formatOffset(minutes) {
    const sign = minutes < 0 ? '−' : '+';
    const absolute = Math.abs(minutes);

    return `UTC${sign}${String(Math.floor(absolute / 60)).padStart(2, '0')}:${String(absolute % 60).padStart(2, '0')}`;
}

export function getTimezoneOptions(selectedTimezone = null) {
    const zones = typeof Intl.supportedValuesOf === 'function'
        ? Intl.supportedValuesOf('timeZone')
        : [Intl.DateTimeFormat().resolvedOptions().timeZone || 'Europe/Kyiv'];
    const names = [...new Set(['UTC', ...zones, ...(selectedTimezone ? [selectedTimezone] : [])])];
    const now = new Date();

    return names.map(timezone => {
        const offset = offsetMinutes(timezone, now);

        return {
            value: timezone,
            label: `${formatOffset(offset)} — ${timezone}`,
            offset,
        };
    }).sort((a, b) => a.offset - b.offset || a.value.localeCompare(b.value));
}
