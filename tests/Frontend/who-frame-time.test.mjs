import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
import { compileScript, parse } from '@vue/compiler-sfc';
import { createRenderer, nextTick } from 'vue';

// Mount real Vue components without a browser: only the DOM host operations are stubbed.
function node(type, text = '') { return { type, text, children: [], props: {}, parent: null }; }
const renderer = createRenderer({
    createElement: type => node(type),
    createText: text => node('#text', text),
    createComment: text => node('#comment', text),
    setText: (element, text) => { element.text = text; },
    setElementText: (element, text) => { element.text = text; element.children = []; },
    patchProp: (element, key, previous, value) => { element.props[key] = value; },
    parentNode: element => element.parent,
    nextSibling: element => element.parent?.children[element.parent.children.indexOf(element) + 1] ?? null,
    remove(element) {
        if (element.parent) element.parent.children.splice(element.parent.children.indexOf(element), 1);
        element.parent = null;
    },
    insert(element, parent, anchor = null) {
        if (element.parent) element.parent.children.splice(element.parent.children.indexOf(element), 1);
        const index = anchor ? parent.children.indexOf(anchor) : -1;
        parent.children.splice(index < 0 ? parent.children.length : index, 0, element);
        element.parent = parent;
    },
});

test('saving timezone updates both lists immediately and survives presence updates and return to server time', async () => {
    const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'who-frame-time-'));
    const listeners = new Map();
    const requests = [];
    const parent = { postMessage: message => requests.push(message) };
    const top = { postMessage() {} };
    globalThis.window = {
        location: { origin: 'https://game.test' }, parent, top,
        gameTranslate: text => text, initPlayerMenu() {},
        addEventListener: (type, listener) => listeners.set(type, listener),
        removeEventListener: type => listeners.delete(type),
    };
    globalThis.document = { querySelector: () => ({ content: 'test-csrf' }) };

    async function compile(name, replacements = {}) {
        const url = new URL(`../../resources/js/who/${name}.vue`, import.meta.url);
        const { descriptor } = parse(fs.readFileSync(url, 'utf8'), { filename: name + '.vue' });
        let code = compileScript(descriptor, { id: name, inlineTemplate: true }).content;
        code = code.replace(/from ['"]vue['"]/g, `from ${JSON.stringify(import.meta.resolve('vue'))}`);
        for (const [from, to] of Object.entries(replacements)) code = code.replace(`'${from}'`, JSON.stringify(to));
        const output = pathToFileURL(path.join(directory, name + '.mjs'));
        fs.writeFileSync(output, code);
        return output.href;
    }

    let app;
    try {
        const player = await compile('WhoPlayer', { './time.js': new URL('../../resources/js/who/time.js', import.meta.url).href });
        const frame = (await import(await compile('WhoFrame', { './WhoPlayer.vue': player, '../shared/timers.js': new URL('../../resources/js/shared/timers.js', import.meta.url).href }))).default;
        const user = {
            id: 1, name: 'Test', lvl: 50, time: '08:28', lastOnlineAt: '2026-12-03T08:28:00Z', isOnline: true,
            location_id: 10, location_scope: 'location:10',
        };
        const root = node('root');
        app = renderer.createApp(frame, { page: {
            viewerId: 1, viewerLocationId: 10, ignoredIds: [], icons: {}, urls: { infoBase: '/info/u/' },
            chatTime: { mode: 'server', timezone: 'Europe/Kyiv' }, onlineUsers: [user], locationUsers: [user],
        } });
        app.mount(root);
        const times = () => {
            const found = [];
            function visit(element) {
                if (element.type === 'span' && element.props.class === 'time') found.push(element.text);
                element.children.forEach(visit);
            }
            visit(root);
            return found;
        };
        const receive = async (source, data) => {
            listeners.get('message')({ origin: window.location.origin, source, data });
            await nextTick();
        };

        assert.ok(requests.some(message => message.type === 'requestWhoTimezone'));
        assert.deepEqual(times(), ['08:28', '08:28']);
        await receive(parent, { type: 'updateWhoTimezone', timezone: 'Europe/Kyiv' });
        assert.deepEqual(times(), ['10:28', '10:28']);
        await receive(top, { type: 'onlinePresenceSnapshot', viewerLocationId: 10, users: [
            { ...user, last_online_at: '2026-12-03T09:00:00Z', time: '09:00' },
        ] });
        assert.deepEqual(times(), ['11:00', '11:00']);
        await receive(parent, { type: 'updateWhoTimezone', timezone: 'UTC' });
        assert.deepEqual(times(), ['09:00', '09:00']);
        await receive({}, { type: 'updateWhoTimezone', timezone: 'Europe/Kyiv' });
        assert.deepEqual(times(), ['09:00', '09:00']);

        await receive(top, { type: 'onlinePresenceSnapshot', viewerLocationId: 10, users: [
            { ...user, id: 2, name: 'Socket only' },
        ] });
        assert.deepEqual(times(), ['08:28', '08:28']);

        await receive(top, { type: 'onlinePresenceSnapshot', viewerLocationId: 10, users: [] });
        assert.deepEqual(times(), ['08:28', '08:28']);
    } finally {
        app?.unmount();
        fs.rmSync(directory, { recursive: true, force: true });
        delete globalThis.window;
        delete globalThis.document;
    }
});
