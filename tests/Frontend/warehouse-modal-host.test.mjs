import assert from 'node:assert/strict';
import { test } from 'node:test';
import { createDeliveryModalHost } from '../../resources/js/warehouse/modalHost.js';

function document(game = false) {
    const nodes = [];
    const make = tag => ({ tag, remove() { nodes.splice(nodes.indexOf(this), 1); } });
    return {
        nodes, createElement: make,
        head: { appendChild: node => nodes.push(node) }, body: { appendChild: node => nodes.push(node) },
        getElementById: id => id === 'game-frame' && game ? {} : nodes.find(node => node.id === id),
    };
}

test('delivery dialog is mounted in the main game document rather than the game iframe', () => {
    const local = document();
    const main = document(true);
    const target = createDeliveryModalHost({ document: local, top: { document: main } }, '.modal {}');
    assert.ok(main.nodes.includes(target));
    assert.equal(local.nodes.length, 0);
    assert.equal(main.getElementById('warehouse-delivery-shared-styles').textContent, '.modal {}');
    target.remove();
    assert.equal(main.nodes.includes(target), false);
});

test('reopening the page refreshes existing modal styles without adding duplicate stylesheets', () => {
    const main = document(true);
    const host = { document: document(), top: { document: main } };
    createDeliveryModalHost(host, 'old');
    createDeliveryModalHost(host, 'new');
    assert.equal(main.nodes.filter(node => node.tag === 'style').length, 1);
    assert.equal(main.getElementById('warehouse-delivery-shared-styles').textContent, 'new');
});

test('standalone and cross-origin frames retain a local dialog', () => {
    const local = document();
    const host = { document: local, top: { get document() { throw new Error('Cross origin'); } } };
    assert.ok(local.nodes.includes(createDeliveryModalHost(host, 'styles')));
    const root = document();
    assert.ok(local.nodes.includes(createDeliveryModalHost({ document: local, top: { document: root } }, 'styles')));
    assert.equal(root.nodes.length, 0);
});
