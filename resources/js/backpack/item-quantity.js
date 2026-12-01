export function itemQuantityPayload(action, quantity, available) {
    const count = Math.min(available, Math.max(1, Math.trunc(Number(quantity)) || 1));
    return action === 'drop' ? { c: 1, qty: count } : { quantity: count };
}
