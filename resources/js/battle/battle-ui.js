export function translate(key) {
    return window.gameTranslate?.(key) ?? key;
}

export function statPercent({ current, max }) {
    return max > 0 ? Math.min(100, Math.max(0, Math.round(current / max * 100))) : 0;
}

export function openFightInfo(event) {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    window.open(event.currentTarget.href, '', 'width=730,height=550,resizable=yes,scrollbars=yes');
}
