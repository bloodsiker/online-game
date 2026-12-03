import test from 'node:test';
import assert from 'node:assert/strict';
import { formatWhoTime } from '../../resources/js/who/time.js';

test('server time stays in UTC regardless of the browser timezone', () => {
    assert.equal(formatWhoTime('2026-12-03T08:28:18+00:00', 'UTC'), '08:28');
    assert.equal(formatWhoTime('2026-12-03T10:28:18+02:00', 'UTC'), '08:28');
});

test('IANA zones use the offset of the timestamp, including DST transitions', () => {
    for (const [instant, expected] of [
        ['2026-01-15T08:28:18Z', '10:28'],
        ['2026-07-15T08:28:18Z', '11:28'],
        ['2026-03-29T00:59:00Z', '02:59'],
        ['2026-03-29T01:00:00Z', '04:00'],
        ['2026-10-25T00:59:00Z', '03:59'],
        ['2026-10-25T01:00:00Z', '03:00'],
    ]) {
        assert.equal(formatWhoTime(instant, 'Europe/Kyiv'), expected);
    }
});

test('switching timezone repeatedly formats the original instant without accumulating offsets', () => {
    const instant = '2026-12-03T23:50:00Z';
    for (const zone of ['Europe/Kyiv', 'Asia/Kolkata', 'UTC', 'Europe/Kyiv', 'UTC']) {
        const expected = { 'Europe/Kyiv': '01:50', 'Asia/Kolkata': '05:20', UTC: '23:50' }[zone];
        assert.equal(formatWhoTime(instant, zone), expected);
    }
});

test('legacy fixed UTC offsets still work, including fractional hours and midnight', () => {
    assert.equal(formatWhoTime('2026-12-03T23:50:00Z', '+05:30'), '05:20');
    assert.equal(formatWhoTime('2026-12-03T02:00:00Z', '-03:30'), '22:30');
    assert.equal(formatWhoTime('2026-12-03T00:00:00Z', 'UTC'), '00:00');
});

test('missing or invalid timestamps preserve the legacy label; invalid timezone falls back to UTC', () => {
    assert.equal(formatWhoTime(null, 'Europe/Kyiv', '08:28'), '08:28');
    assert.equal(formatWhoTime('invalid', 'Europe/Kyiv'), '--:--');
    assert.equal(formatWhoTime('2026-12-03T08:28:18Z', 'invalid'), '08:28');
});
