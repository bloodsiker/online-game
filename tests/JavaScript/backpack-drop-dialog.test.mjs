import assert from 'node:assert/strict';
import test from 'node:test';
import { itemQuantityPayload } from '../../resources/js/backpack/item-quantity.js';

test('drop confirmation submits one item for a single-item stack', () => {
    assert.deepEqual(itemQuantityPayload('drop', '', 1), { c: 1, qty: 1 });
});

test('the selected drop quantity is capped by the stack size', () => {
    assert.deepEqual(itemQuantityPayload('drop', 10, 5), { c: 1, qty: 5 });
});

test('bulk use sends a whole quantity using the use endpoint contract', () => {
    assert.deepEqual(itemQuantityPayload('bulk', 3.8, 12), { quantity: 3 });
});
