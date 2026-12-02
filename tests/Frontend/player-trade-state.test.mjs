import assert from 'node:assert/strict';
import test from 'node:test';
import { createTradeState } from '../../resources/js/player-trade/state.js';

const clone = value => JSON.parse(JSON.stringify(value));
function fixture() {
    const server = { status: 'active', my_side: 'initiator', can_trade: true, block_message: '', wallet: 100,
        offer_token: 'token-1', inventory: [{backpack_id: 10, item_id: 100, name: 'Potion', count: 5, stackable: true}],
        initiator: {name: 'A', items: [], money: 0, confirmed: false}, target: {name: 'B', items: [], money: 0, confirmed: false},
    };
    const calls = [];
    const request = async (url, method, data) => {
        calls.push({url, method, data});
        if (url === 'offer') {
            server.initiator = { ...server.initiator, items: data.items.map(item => ({...server.inventory.find(row => row.backpack_id === item.backpack_id), count: item.count})), money: data.money, confirmed: false };
            server.target.confirmed = false;
            server.offer_token += '-changed';
        }
        if (url === 'confirm') server.initiator.confirmed = data.confirmed;
        if (url === 'cancel') server.status = 'cancelled';
        return clone(server);
    };
    const state = createTradeState(clone(server), {request: (...args) => f.request(...args), urls: {state: 'state', offer: 'offer', confirm: 'confirm', cancel: 'cancel'}});
    const f = {state, server, calls, request};
    return f;
}

test('keeps a local offer during realtime updates and subtracts it from the visible inventory', async () => {
    const f = fixture();
    try {
        const row = f.server.inventory[0];
        f.state.add(row, 3); f.state.setMoney('20');
        f.server.target.money = 8;
        await f.state.refresh();
        assert.equal(f.state.remaining(row), 2);
        assert.equal(f.state.draft.money, '20');
        assert.equal(f.state.other.value.money, 8);
        await f.state.save();
        assert.equal(f.server.initiator.items[0].count, 3);
        assert.equal(f.server.inventory[0].count, 5);
        assert.equal(f.state.dirty.value, false);
        f.state.remove(10); await f.state.save();
        assert.equal(f.state.remaining(row), 5);
    } finally { f.state.stop(); }
});

test('flushes the draft before confirmation, sends its token and allows changing back to not ready', async () => {
    const f = fixture();
    try {
        f.state.setMoney(10);
        await f.state.ready();
        assert.deepEqual(f.calls.map(call => call.url), ['offer', 'state', 'confirm', 'state']);
        assert.equal(f.calls[2].data.offer_token, f.server.offer_token);
        assert.equal(f.state.confirmed.value, true);
        await f.state.ready();
        assert.equal(f.state.confirmed.value, false);
    } finally { f.state.stop(); }
});

test('requires review when the partner changes an offer while the draft is being saved', async () => {
    const f = fixture();
    const request = f.request;
    f.request = (...args) => { if (args[0] === 'offer') f.server.target.money = 25; return request(...args); };
    try {
        f.state.add(f.server.inventory[0], 1);
        await f.state.ready();
        assert.equal(f.calls.some(call => call.url === 'confirm'), false);
        assert.equal(f.state.failed.value, true);
        assert.match(f.state.message.value, /Предложение изменилось/);
        assert.equal(f.state.other.value.money, 25);
    } finally { f.state.stop(); }
});

test('does not double-confirm and defers websocket synchronization until the write is done', async () => {
    const f = fixture(), request = f.request;
    let release;
    f.request = (url, ...args) => url === 'confirm' ? new Promise(resolve => { release = () => resolve(request(url, ...args)); }) : request(url, ...args);
    try {
        const first = f.state.ready();
        await f.state.ready();
        await f.state.refresh();
        assert.equal(f.state.busy.value, true);
        release(); await first;
        await new Promise(resolve => setImmediate(resolve));
        assert.equal(f.calls.filter(call => call.url === 'confirm').length, 1);
        assert.equal(f.state.confirmed.value, true);
    } finally { f.state.stop(); }
});

test('never replays a lost write and blocks actions until the authoritative state can be fetched', async () => {
    const f = fixture(), request = f.request;
    let writes = 0;
    f.request = async url => { if (url === 'offer') writes++; throw new Error('Offline'); };
    try {
        f.state.setMoney(12); await f.state.save();
        assert.equal(writes, 1);
        assert.equal(f.state.stale.value, true);
        await f.state.save(); await f.state.ready();
        assert.equal(writes, 1);
        f.request = request;
        await f.state.manualRefresh();
        assert.equal(f.state.stale.value, false);
        assert.equal(f.state.draft.money, 0);
    } finally { f.state.stop(); }
});

test('blocks and clears unsaved readiness when a participant leaves the location', async () => {
    const f = fixture();
    try {
        f.state.setMoney(15);
        f.server.can_trade = false;
        f.server.block_message = 'Other location';
        await f.state.refresh();
        assert.equal(f.state.blocked.value, true);
        assert.equal(f.state.dirty.value, false);
        await f.state.ready();
        assert.equal(f.calls.some(call => call.method !== 'GET'), false);
    } finally { f.state.stop(); }
});

test('manual refresh saves pending edits and cancellation switches to the terminal state', async () => {
    const f = fixture();
    try {
        f.state.add(f.server.inventory[0], 2);
        await f.state.manualRefresh();
        assert.equal(f.state.own.value.items[0].count, 2);
        await f.state.cancel();
        assert.equal(f.state.state.value.status, 'cancelled');
        assert.equal(f.state.blocked.value, true);
    } finally { f.state.stop(); }
});
