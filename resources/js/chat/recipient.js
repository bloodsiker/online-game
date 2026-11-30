// Префикс адресата в поле ввода: повторный клик по тому же нику переключает to[NAME] ↔ prv[NAME],
// текст сообщения и разделитель после префикса сохраняются. Возвращает null, если имя пустое.
export function applyRecipient(value, name, forcedMode) {
    if (typeof name !== 'string' || !name.trim()) return null;
    const recipient = name.trim();
    const current = value.match(/^\s*(to|prv)\[([^\]]+)\](\s*-?\s*)/i);
    const sameRecipient = current && current[2].toLocaleLowerCase() === recipient.toLocaleLowerCase();
    const mode = forcedMode || (sameRecipient && current[1].toLowerCase() === 'to' ? 'prv' : 'to');
    const text = current ? value.slice(current[0].length) : value;
    return `${mode}[${recipient}]${current?.[3] || ' '}${text}`;
}
