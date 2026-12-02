import assert from 'node:assert/strict';
import { test } from 'node:test';
import { createRenderer } from 'vue';
import { useGathering } from '../../resources/js/gathering/useGathering.js';

const renderer = createRenderer({
    createElement: () => ({}), createComment: () => ({}), createText: () => ({}),
    insert() {}, remove() {}, patchProp() {}, setText() {}, setElementText() {},
    parentNode: () => null, nextSibling: () => null,
});
const deferred = () => {
    let resolve;
    const promise = new Promise(done => { resolve = done; });
    return { promise, resolve };
};
const response = data => ({ ok: true, json: async () => data });
const attempt = { nodeId: 1, startedAt: new Date().toISOString(), completesAt: new Date(Date.now()+60000).toISOString() };
const state = activeAttempt => ({ enabled:true, nodes:[{id:1}], professions:[], activeAttempt, serverTime:new Date().toISOString() });

function mount(request) {
    const callbacks = new Map();
    let frame = 0;
    global.requestAnimationFrame = callback => { callbacks.set(++frame, callback); return frame; };
    global.cancelAnimationFrame = id => callbacks.delete(id);
    global.window = {
        gameTranslate: text => text, GameActionRequest: { request }, parent:{}, top:{},
        addEventListener() {}, removeEventListener() {},
        Echo: { channel: () => ({ listen() { return this; }, stopListening() {} }), leave() {} },
    };
    global.document = { querySelector: () => ({ content:'token' }) };
    Object.defineProperty(global, 'navigator', { configurable:true, value:{ sendBeacon() {} } });
    let api;
    const app = renderer.createApp({
        setup() {
            api = useGathering({ ...state(null), mapId:1, stateUrl:'/state', startUrl:'/start/__NODE__', completeUrl:'/complete', cancelUrl:'/cancel' });
            return () => null;
        },
    });
    app.mount({});
    return {
        api,
        tick() {
            const batch = [...callbacks.values()];
            callbacks.clear();
            batch.forEach(callback => callback());
        },
        close: () => app.unmount(),
    };
}
const settle = () => new Promise(resolve => setImmediate(resolve));

test('double start sends only one mutation while the first request is pending', async () => {
    const pending = deferred();
    let starts = 0;
    const view = mount(url => {
        if (url.startsWith('/start/')) { starts++; return pending.promise; }
        return Promise.resolve(response(state(attempt)));
    });
    try {
        const first = view.api.start(1);
        await view.api.start(1);
        assert.equal(starts, 1);
        assert.equal(view.api.busy.value, true);
        pending.resolve(response({ ok:true, attempt }));
        await first;
        await settle();
        assert.deepEqual(view.api.attempt.value, attempt);
    } finally { view.close(); }
});

test('a snapshot requested before start cannot erase the new active attempt', async () => {
    const snapshot = deferred();
    let reads = 0;
    const view = mount(url => {
        if (url === '/state' && ++reads === 1) return snapshot.promise;
        if (url.startsWith('/start/')) return Promise.resolve(response({ ok:true, attempt }));
        return Promise.resolve(response(state(attempt)));
    });
    try {
        const refreshing = view.api.refresh();
        await view.api.start(1);
        assert.deepEqual(view.api.attempt.value, attempt);
        snapshot.resolve(response(state(null)));
        await refreshing;
        await settle();
        assert.deepEqual(view.api.attempt.value, attempt);
        assert.equal(reads, 2);
    } finally { view.close(); }
});

test('a rejected start keeps its error visible without creating an attempt', async () => {
    const view = mount(url => Promise.resolve(response(url.startsWith('/start/') ? { ok:false, message:'Нет инструмента' } : state(null))));
    try {
        await view.api.start(1);
        await settle();
        assert.equal(view.api.attempt.value, null);
        assert.equal(view.api.modalVisible.value, true);
        assert.equal(view.api.modalError.value, 'Нет инструмента');
        await view.api.cancel();
        assert.equal(view.api.modalVisible.value, false);
    } finally { view.close(); }
});

test('completion is sent once and records the main reward plus bonus resources', async () => {
    const finishing = deferred();
    const elapsed = { ...attempt, startedAt:new Date(Date.now()-10000).toISOString(), completesAt:new Date(Date.now()-1000).toISOString() };
    let completions = 0, finished = false;
    const view = mount(url => {
        if (url.startsWith('/start/')) return Promise.resolve(response({ ok:true, attempt:elapsed }));
        if (url === '/complete') {
            completions++;
            return finishing.promise.then(value => { finished = true; return value; });
        }
        return Promise.resolve(response(state(finished ? null : elapsed)));
    });
    try {
        await view.api.start(1);
        await settle();
        view.tick();
        view.tick();
        assert.equal(completions, 1);
        finishing.resolve(response({ ok:true, reward:{shareItemId:5,name:'Дерево',count:2}, bonusRewards:[{shareItemId:6,name:'Смола',count:1}] }));
        await settle();
        assert.equal(view.api.inventory[5].count, 2);
        assert.equal(view.api.inventory[6].count, 1);
        assert.equal(view.api.attempt.value, null);
        assert.equal(view.api.modalVisible.value, false);
    } finally { view.close(); }
});

test('map clock updates do not move the active progress bar backward or forward', async () => {
    const realNow = Date.now;
    const clock = realNow();
    Date.now = () => clock;
    const active = { ...attempt, startedAt:new Date(clock-10000).toISOString(), completesAt:new Date(clock+10000).toISOString() };
    let serverTime = new Date(clock).toISOString();
    const view = mount(url => Promise.resolve(response(url.startsWith('/start/')
        ? { ok:true, attempt:active }
        : { ...state(active), serverTime })));
    try {
        await view.api.start(1);
        await settle();
        view.tick();
        const before = view.api.progress.value;
        assert.ok(before >= 49 && before <= 51);
        serverTime = new Date(clock-1000).toISOString();
        await view.api.refresh();
        view.tick();
        assert.equal(view.api.progress.value, before);
        serverTime = new Date(clock+1000).toISOString();
        await view.api.refresh();
        view.tick();
        assert.equal(view.api.progress.value, before);
    } finally { view.close(); Date.now = realNow; }
});
