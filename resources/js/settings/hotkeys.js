const KEY_NAMES = {
    ArrowUp: '↑', ArrowDown: '↓', ArrowLeft: '←', ArrowRight: '→',
    PageUp: 'PgUp', PageDown: 'PgDn', Space: 'Space', Minus: '-', Equal: '=',
    BracketLeft: '[', BracketRight: ']', Semicolon: ';', Quote: "'", Backquote: '`',
    Backslash: '\\', Comma: ',', Period: '.', Slash: '/',
};

export function codeLabel(code) {
    if (KEY_NAMES[code]) return KEY_NAMES[code];
    if (/^Key[A-Z]$/.test(code)) return code.slice(3);
    if (/^Digit[0-9]$/.test(code)) return code.slice(5);
    if (/^Numpad/.test(code)) return `Num ${code.slice(6)}`;
    return code || '—';
}

export function conflictingLabel(rows, code, current = null) {
    if (!code) return null;
    const owner = rows.find(row => row.code === code && row.key !== current);
    return owner?.label ?? null;
}

export function resetAll(rows, magicRows) {
    return {
        hotkeys: Object.fromEntries(rows.map(row => [row.action, row.default])),
        magicHotkeys: Object.fromEntries(magicRows.map(row => [row.id, ''])),
    };
}
