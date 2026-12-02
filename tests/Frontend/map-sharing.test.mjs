import assert from 'node:assert/strict';
import { test } from 'node:test';
import { mapSharing } from '../../resources/js/map-frame/mapSharing.js';

const page = { viewerId: 1, publicMapUrl: 'http://localhost:85/map/1p0OH76' };
function game() {
    const sent = [];
    let closed = 0;
    return { location: { href: 'http://localhost:85/on-map', origin: 'http://localhost:85' },
        top: { document: { getElementById: () => ({ contentDocument: { getElementById: () => ({ contentWindow: { chatShareMapUrl: async url => { sent.push(url); return true; } } }) } }) }, closeMapFullscreen: () => closed++ }, get closed() { return closed; }, frameElement: { id: 'map-frame' }, sent };
}

test('sharing sends a standalone map message and then closes fullscreen', async () => {
    const host = game();
    const sharing = mapSharing(page, host);
    const url = sharing.link(18);
    assert.equal(url, page.publicMapUrl + '?highlight_location=18');
    await sharing.share(url);
    assert.deepEqual(host.sent, [url]);
    assert.equal(host.closed, 1);
});

test('fullscreen uses the same iframe and retains sharing', () => {
    const host = game();
    host.frameElement.className = 'map-fs-open';
    assert.ok(mapSharing(page, host).link(18));
});

test('standalone and public maps and unauthenticated viewers cannot share', () => {
    const host = game();
    host.top = host;
    assert.equal(mapSharing(page, host).link(18), null);
    const publicHost = game();
    publicHost.frameElement.id = 'public-map';
    assert.equal(mapSharing(page, publicHost).link(18), null);
    assert.equal(mapSharing({ ...page, viewerId: 0 }, game()).link(18), null);
});

test('invalid locations, external URLs and a different map are rejected', async () => {
    const host = game();
    const sharing = mapSharing(page, host);
    assert.equal(sharing.link(0), null);
    assert.equal(sharing.link('oops'), null);
    await sharing.share('https://example.org/map/1p0OH76?highlight_location=18');
    await sharing.share('http://localhost:85/map/other?highlight_location=18');
    assert.deepEqual(host.sent, []);
});

test('fullscreen stays open if chat rejects the message', async () => {
    const host = game();
    host.top.document.getElementById = () => ({ contentDocument: { getElementById: () => ({ contentWindow: { chatShareMapUrl: async () => false } }) } });
    const sharing = mapSharing(page, host);
    await sharing.share(sharing.link(18));
    assert.equal(host.closed, 0);
});

test('menu remains available if the map loads before the chat input', async () => {
    const host = game();
    const readyChat = host.top.document.getElementById;
    const notices = [];
    host.top.systemInfo = message => notices.push(message);
    host.top.document.getElementById = () => null;
    const sharing = mapSharing(page, host);
    const url = sharing.link(18);
    assert.equal(url, page.publicMapUrl + '?highlight_location=18');
    await sharing.share(url);
    assert.equal(notices.length, 1);
    assert.equal(host.closed, 0);
    host.top.document.getElementById = readyChat;
    await sharing.share(url);
    assert.deepEqual(host.sent, [url]);
    assert.equal(host.closed, 1);
});
