import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../../public/js/item_tooltip.js', import.meta.url), 'utf8');
const code = source.slice(source.indexOf('let itemTooltipIframeShift ='), source.indexOf('function itemTooltipPosition('));
const root = { frameElement: null };
const frame = { parent: root, frameElement: { getBoundingClientRect: () => ({ left: 200, top: 50 }) } };
const context = { window: frame };
runInNewContext(code + '\nglobalThis.shift = itemTooltipIframeShift;', context);

test('ordinary iframe tooltips retain the existing frame offset', () => {
    assert.equal(context.shift().left, 200);
    assert.equal(context.shift().top, 50);
});

test('teleported dialog tooltips use the main document coordinates without adding iframe offset', () => {
    assert.equal(context.shift(root).left, 0);
    assert.equal(context.shift(root).top, 0);
});
