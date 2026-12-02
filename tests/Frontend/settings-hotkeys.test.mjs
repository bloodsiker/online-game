import assert from 'node:assert/strict';
import test from 'node:test';
import { codeLabel, conflictingLabel, resetAll } from '../../resources/js/settings/hotkeys.js';

test('hotkey code labels follow the game notation', () => {
    assert.equal(codeLabel('ArrowUp'), '↑');
    assert.equal(codeLabel('PageDown'), 'PgDn');
    assert.equal(codeLabel('KeyQ'), 'Q');
    assert.equal(codeLabel('Digit0'), '0');
    assert.equal(codeLabel('NumpadAdd'), 'Num Add');
    assert.equal(codeLabel(''), '—');
});

test('conflict lookup ignores the row being edited', () => {
    const rows = [
        { key: 'hotkey:attack', label: 'Атака', code: 'Space' },
        { key: 'magic:4', label: 'Огненный шар', code: 'KeyB' },
    ];
    assert.equal(conflictingLabel(rows, 'Space', 'hotkey:attack'), null);
    assert.equal(conflictingLabel(rows, 'KeyB', 'hotkey:attack'), 'Огненный шар');
    assert.equal(conflictingLabel(rows, ''), null);
});

test('reset all restores defaults and clears spell keys', () => {
    const result = resetAll(
        [{ action: 'attack', default: 'Space' }, { action: 'map', default: 'KeyM' }],
        [{ id: 4 }, { id: 9 }],
    );
    assert.deepEqual(result.hotkeys, { attack: 'Space', map: 'KeyM' });
    assert.deepEqual(result.magicHotkeys, { 4: '', 9: '' });
});
