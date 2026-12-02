import assert from 'node:assert/strict';
import { test } from 'node:test';
import { createRenderer } from 'vue';
import { useGamePage } from '../../resources/js/shared/useGamePage.js';

const response = (data, status = 200) => ({ ok: status >= 200 && status < 300, status, json: async () => data });
const tick = () => new Promise(resolve => setImmediate(resolve));
function harness(request, read) {
    const events = new Map();
    const pushes = [];
    globalThis.window = {
        location: new URL('https://game.test/page'),
        history: { pushState: (_, __, url) => pushes.push(url), replaceState() {} },
        addEventListener: (key, listener) => events.set(key, listener),
        removeEventListener: key => events.delete(key),
        GameActionRequest: {
            request,
            sameOriginUrl(url) { const target = new URL(url, window.location); return target.origin === window.location.origin ? target : null; },
        },
    };
    globalThis.fetch = read;
    const renderer = createRenderer({
        createComment: () => ({}), insert() {}, remove() {}, parentNode() {}, nextSibling() {},
    });
    let state;
    const app = renderer.createApp({ setup() { state = useGamePage({ version: 1 }, { valid: value => Number.isInteger(value?.version), fallback: 'Unavailable' }); return () => null; } });
    app.mount({});
    return { state, pushes, events, close: () => app.unmount() };
}

test('serializes mutations and navigates only after the authoritative refresh', async () => {
    let complete;
    let writes = 0;
    const reads = [];
    const h = harness(async () => { writes++; return new Promise(resolve => complete = resolve); }, async url => { reads.push(url); return response({ version: reads.length + 1 }); });
    try {
        const pending = h.state.mutate('/write', new URLSearchParams());
        h.state.mutate('/duplicate', new URLSearchParams());
        h.state.navigate('/other');
        assert.equal(writes, 1);
        assert.equal(reads.length, 0);
        complete(response({ success: true, message: 'Done' }));
        await pending;
        await tick();
        assert.deepEqual(reads, ['https://game.test/page', 'https://game.test/other']);
        assert.deepEqual(h.pushes, ['https://game.test/other']);
        assert.equal(h.state.busy.value, false);
    } finally { h.close(); }
});

test('a lost mutation response is never replayed and blocks writes until state is known', async () => {
    let writes = 0;
    let reads = 0;
    const h = harness(async () => { writes++; throw new Error('Network lost'); }, async () => { reads++; throw new Error('Offline'); });
    try {
        await h.state.mutate('/write', new URLSearchParams());
        assert.equal(h.state.stale.value, true);
        assert.equal(h.state.failed.value, true);
        await h.state.mutate('/write', new URLSearchParams());
        assert.equal(writes, 1);
        assert.equal(reads, 1);
        globalThis.fetch = async () => response({ version: 2 });
        h.state.refresh();
        await tick();
        assert.equal(h.state.stale.value, false);
        assert.equal(h.state.page.value.version, 2);
    } finally { h.close(); }
});

test('validation errors keep form data and display the first field error', async () => {
    let reads = 0;
    const h = harness(async () => response({ message: 'Invalid data', errors: { price: ['Price must be positive'] } }, 422), async () => { reads++; return response({ version: 2 }); });
    try {
        await h.state.mutate('/write', new URLSearchParams());
        assert.equal(reads, 0);
        assert.equal(h.state.page.value.version, 1);
        assert.equal(h.state.message.value, 'Price must be positive');
        assert.equal(h.state.failed.value, true);
        assert.equal(h.state.stale.value, false);
    } finally { h.close(); }
});

test('a failed craft still refreshes consumed ingredients and reports failure', async () => {
    const h = harness(async () => response({ success: false, message: 'Craft failed' }), async () => response({ version: 2 }));
    try {
        await h.state.mutate('/craft', new URLSearchParams());
        assert.equal(h.state.page.value.version, 2);
        assert.equal(h.state.failed.value, true);
        assert.equal(h.state.message.value, 'Craft failed');
    } finally { h.close(); }
});

test('follows a successful server destination while rejecting external navigation', async () => {
    const reads = [];
    const h = harness(async () => response({ success: true, nextUrl: 'https://game.test/outpost' }), async url => { reads.push(url); return response({ version: 2 }); });
    try {
        await h.state.mutate('/send', new URLSearchParams());
        assert.deepEqual(reads, ['https://game.test/outpost']);
        assert.deepEqual(h.pushes, ['https://game.test/outpost']);
        h.state.navigate('https://other.test/path');
        await tick();
        assert.equal(reads.length, 1);
    } finally { h.close(); }
    assert.equal(h.events.size, 0);
});
