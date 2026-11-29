import assert from 'node:assert/strict';
import fs from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const script = fs.readFileSync(new URL('../../public/js/game-action-request.js', import.meta.url), 'utf8');

function setup(fetch) {
    const origin = 'https://game.example.test';
    const window = { location: { origin, href: origin + '/game' } };
    const meta = { content: 'first-token' };
    const submissions = [];
    const document = {
        querySelector: () => meta,
        body: { append() {} },
        createElement(tag) {
            return tag === 'form' ? {
                append(input) { this.input = input; },
                submit() { submissions.push([this.method, this.action, this.target, this.input.name, this.input.value]); },
                remove() {},
            } : {};
        },
    };
    let clock = 0;
    window.frames = { game: { document: {} } };
    vm.runInNewContext(script, { window, document, fetch, URL, Headers, Date: { now: () => clock } });

    return { api: window.GameActionRequest, submissions, origin, advance: milliseconds => { clock += milliseconds; }, frame: window.frames.game };
}

test('game frame actions use same-origin POST with the current token', () => {
    const { api, submissions, origin } = setup();
    assert.equal(api.isAction('/fight/attack/1/2/0'), true);
    assert.equal(api.isAction('/fight/log/12'), false);
    assert.equal(api.submit('https://other.example.test/location/move/east', 'game'), false);
    assert.equal(api.submit('/location/move/east', 'game'), true);
    assert.deepEqual(submissions, [['post', origin + '/location/move/east', 'game', '_token', 'first-token']]);
});

test('refreshes csrf once and repeats only a request rejected with 419', async () => {
    const requests = [];
    const { api } = setup(async (url, options) => {
        const entry = [url, options.headers instanceof Headers ? options.headers.get('X-CSRF-TOKEN') : null];
        requests.push(entry);

        if (url === '/player/csrf-token') return { ok: true, json: async () => ({ token: 'fresh-token' }) };
        return { status: requests.length === 1 ? 419 : 200 };
    });
    const result = await api.request('/gathering/complete', { method: 'POST' });
    assert.equal(result.status, 200);
    assert.deepEqual(requests.map(([, token]) => token), ['first-token', null, 'fresh-token']);
});

test('the first movement after inactivity waits for a fresh token and submits once', async () => {
    let requests = 0;
    const { api, submissions, advance } = setup(async () => {
        requests++;
        return { ok: true, json: async () => ({ token: 'resumed-token' }) };
    });
    advance(60_001);

    assert.equal(api.submit('/location/move/east', 'game'), true);
    assert.equal(api.submit('/location/move/east', 'game'), false);
    assert.equal(submissions.length, 0);
    await new Promise(setImmediate);
    assert.equal(requests, 1);
    assert.equal(submissions.length, 1);
    assert.equal(submissions[0].at(-1), 'resumed-token');
});

test('the deferred action is discarded if the game frame has navigated', async () => {
    const { api, submissions, advance, frame } = setup(async () => ({
        ok: true, json: async () => ({ token: 'resumed-token' }),
    }));
    advance(60_001);

    api.submit('/location/move/east', 'game');
    frame.document = {};
    await new Promise(setImmediate);

    assert.equal(submissions.length, 0);
});

test('an expired session never sends a movement with its old token', async () => {
    const { api, submissions, advance } = setup(async () => ({ ok: false, status: 401 }));
    advance(60_001);
    api.submit('/location/move/east', 'game');
    await new Promise(setImmediate);

    assert.equal(submissions.length, 0);
});
