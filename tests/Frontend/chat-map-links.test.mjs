import assert from 'node:assert/strict';
import { test } from 'node:test';
import { configureInternalLinks, hydrateLinkTitles } from '../../resources/js/chat/linkTitles.js';

const origin = 'https://eternum-rpg.com';
const href = origin + '/map/1p0OH76?highlight_location=18';
function setup(openMapFullscreen) {
    global.window = { location: { origin, href: origin + '/chat' }, parent: { openMapFullscreen }, setTimeout, clearTimeout };
}
test('map link uses the map name without changing the destination or highlight', async () => {
    setup();
    let requested;
    global.fetch = async (url, options) => {
        requested = { url, options };
        return { ok: true, url, json: async () => ({ name: 'Нейрин', title: 'Карта «Нейрин» - Торговая лавка (18)' }) };
    };
    const link = { href, isConnected: true, textContent: href };
    hydrateLinkTitles({ querySelectorAll: () => [link] });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(link.textContent, 'Карта «Нейрин» - Торговая лавка (18)');
    assert.equal(link.href, href);
    assert.equal(requested.url, origin + '/map/1p0OH76?highlight_location=18');
    assert.equal(requested.options.headers.Accept, 'application/json');
});

test('production map URL resolves its title on localhost while retaining its original destination', async () => {
    let requested;
    setup();
    window.location = { origin: 'http://localhost:85', href: 'http://localhost:85/chat/text' };
    configureInternalLinks(['eternum-rpg.com', 'www.eternum-rpg.com']);
    global.fetch = async (url) => {
        requested = url;
        return { ok: true, url, json: async () => ({ name: 'Нейрин', title: 'Карта «Нейрин» - Торговая лавка (18)' }) };
    };
    const link = { href, isConnected: true, textContent: href };
    hydrateLinkTitles({ querySelectorAll: () => [link] });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(link.textContent, 'Карта «Нейрин» - Торговая лавка (18)');
    assert.equal(requested, 'http://localhost:85/map/1p0OH76?highlight_location=18');
    assert.equal(link.href, href);
});
