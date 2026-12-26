import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

const source = fs.readFileSync(new URL('../../public/js/game-shortcuts.js', import.meta.url), 'utf8');

function setup(hotkeys, magicHotkeys, spellButton) {
    function doc() {
        return {
            documentElement: { dataset: {} }, handlers: {}, frames: [],
            addEventListener(type, handler) { this.handlers[type] = handler; },
            querySelectorAll() { return this.frames; },
            getElementById() { return null; },
        };
    }
    const main = doc();
    const game = doc();
    const chat = doc();
    const frame = contentDocument => ({ contentDocument, addEventListener() {} });
    const gameFrame = frame(game);
    main.frames = [gameFrame, frame(chat)];
    main.getElementById = () => gameFrame;
    const calls = [];
    const navigations = [];
    let attacks = 0;
    const attackButton = { dataset: { qRepeat: 'true' }, click() { attacks++; } };
    game.getElementById = id => id === 'weapon-attack' ? attackButton : null;
    game.querySelector = selector => selector === '[data-magic-skill-id="7"]' ? spellButton : null;
    const window = {};
    vm.runInNewContext(source, { window, document: main });
    window.GameShortcuts.init({
        frameId: 'game-frame', routes: { backpack: '/backpack', location: '/location' },
        hotkeys, magicHotkeys,
        navigate: url => navigations.push(url),
        useHotbarSlot: slot => { calls.push(slot); return true; },
    });
    function press(document = main, overrides = {}) {
        const event = {
            key: '1', code: 'Digit1', target: { closest: () => null },
            prevented: false, stopped: false,
            preventDefault() { this.prevented = true; },
            stopImmediatePropagation() { this.stopped = true; },
            ...overrides,
        };
        document.handlers.keydown(event);
        return event;
    }
    return { main, game, chat, calls, navigations, press, get attacks() { return attacks; } };
}

test('digits 1–9 select matching slots and zero selects the tenth slot in every game frame', () => {
    const ui = setup();
    for (const document of [ui.main, ui.game, ui.chat]) {
        for (const digit of '1234567890') {
            const event = ui.press(document, { key: digit, code: 'Digit' + digit });
            assert.equal(event.prevented, true);
            assert.equal(event.stopped, true);
        }
    }
    assert.deepEqual(ui.calls, Array(3).fill([1, 2, 3, 4, 5, 6, 7, 8, 9, 10]).flat());
});

test('numpad digits work with Num Lock and do not activate slots with Num Lock off', () => {
    const ui = setup();
    assert.equal(ui.press(ui.game, { code: 'Numpad7', key: '7' }).prevented, true);
    assert.equal(ui.press(ui.game, { code: 'Numpad0', key: '0' }).prevented, true);
    assert.equal(ui.press(ui.game, { code: 'Numpad1', key: 'End' }).prevented, false);
    assert.equal(ui.press(ui.game, { code: 'Numpad0', key: 'Insert' }).prevented, false);
    assert.deepEqual(ui.calls, [7, 10]);
});

test('a configured numpad slot takes priority over the corresponding digit binding', () => {
    const ui = setup({ hotbar_1: 'Numpad7' });
    ui.press(ui.game, { code: 'Numpad7', key: '7' });
    ui.press(ui.game, { code: 'Digit7', key: '7' });
    assert.equal(ui.press(ui.game, { code: 'Numpad7', key: 'Home' }).prevented, false);
    assert.deepEqual(ui.calls, [1, 7]);
});

test('form controls and their children, including editable regions, never activate hotbar slots', () => {
    const ui = setup();
    for (const tag of ['form', 'input', 'textarea', 'select', 'contenteditable', 'textbox', 'combobox']) {
        const event = ui.press(ui.chat, { target: { closest: selector => {
            assert.ok(selector.includes(tag));
            return {};
        } } });
        assert.equal(event.prevented, false);
    }
    ui.press(ui.game, { target: { isContentEditable: true } });
    assert.deepEqual(ui.calls, []);
});

test('slots work while a clicked button keeps focus; Enter, Space and repeated Q stay native', () => {
    const ui = setup();
    const button = { closest: selector => selector === 'button' ? button : null };
    const child = { closest: selector => button.closest(selector) };
    for (const target of [button, child]) {
        // После клика «Атаковать» или заклинания фокус остаётся на кнопке — цифры всё равно берут слот.
        assert.equal(ui.press(ui.game, { target }).prevented, true);
        assert.equal(ui.press(ui.game, { code: 'Numpad1', key: '1', target }).prevented, true);
        assert.equal(ui.press(ui.game, { code: 'Enter', key: 'Enter', target }).prevented, false);
        assert.equal(ui.press(ui.game, { code: 'Space', key: ' ', target }).prevented, false);
    }
    ui.press(ui.game, { key: 'q', code: 'KeyQ', target: button });
    ui.press(ui.game, { key: 'q', code: 'KeyQ', target: button, repeat: true });
    assert.equal(ui.attacks, 2);
    assert.deepEqual(ui.calls, [1, 1, 1, 1]);
    assert.deepEqual(ui.navigations, []);
});

test('held spell key repeats the spell only when its button allows repeating like Q', () => {
    for (const [dataset, expected] of [[{ qRepeat: 'true' }, 3], [{}, 1]]) {
        let casts = 0;
        const ui = setup(undefined, { 7: 'KeyE' }, { dataset, click() { casts++; } });
        ui.press(ui.game, { key: 'e', code: 'KeyE' });
        ui.press(ui.game, { key: 'e', code: 'KeyE', repeat: true });
        ui.press(ui.game, { key: 'e', code: 'KeyE', repeat: true });
        assert.equal(casts, expected);
    }
});

test('modifiers, held keys, composition and previously handled events do not use items', () => {
    const ui = setup();
    for (const flag of ['ctrlKey', 'metaKey', 'altKey', 'shiftKey', 'repeat', 'isComposing', 'defaultPrevented']) {
        const event = ui.press(ui.game, { [flag]: true });
        assert.equal(event.prevented, false);
    }
    assert.deepEqual(ui.calls, []);
});

test('existing navigation shortcuts continue to work outside forms', () => {
    const ui = setup();
    ui.press(ui.game, { key: 'i', code: 'KeyI' });
    assert.deepEqual(ui.navigations, ['/backpack']);
    assert.deepEqual(ui.calls, []);
});
