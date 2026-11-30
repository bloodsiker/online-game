import test from 'node:test';
import assert from 'node:assert/strict';
import { applyRecipient } from '../../resources/js/chat/recipient.js';

function setup(value = '') {
    const input = { value };
    return {
        input,
        set(name, mode) {
            const next = applyRecipient(input.value, name, mode);
            if (next !== null) input.value = next;
        },
    };
}

test('clicks alternate public/private prefixes without losing the message', () => {
    const { input, set } = setup('Привет! [[item_1]]');
    set('BlooDSikeR');
    assert.equal(input.value, 'to[BlooDSikeR] Привет! [[item_1]]');
    set('BlooDSikeR');
    assert.equal(input.value, 'prv[BlooDSikeR] Привет! [[item_1]]');
    set('BlooDSikeR');
    assert.equal(input.value, 'to[BlooDSikeR] Привет! [[item_1]]');
});

test('switching recipient replaces the prefix and preserves text and dash separator', () => {
    const { input, set } = setup('prv[Admin] - Сообщение');
    set('Other');
    assert.equal(input.value, 'to[Other] - Сообщение');
    set('other');
    assert.equal(input.value, 'prv[other] - Сообщение');
});

test('explicit private action remains private and does not erase message', () => {
    const { input, set } = setup('to[Admin] Текст');
    set('Admin', 'prv');
    set('Admin', 'prv');
    assert.equal(input.value, 'prv[Admin] Текст');
    set('');
    assert.equal(input.value, 'prv[Admin] Текст');
});
