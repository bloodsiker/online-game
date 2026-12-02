import assert from 'node:assert/strict';
import { test } from 'node:test';
import { reorderSkills } from '../../resources/js/magic-skills/skill-order.js';

const skills = [1, 2, 3].map(id => ({ id, support: false, equipped: true }));

test('dragging onto the next skill moves it forward instead of leaving it in place', () => {
    const reordered = reorderSkills(skills, 1, 2);
    assert.deepEqual(reordered.map(skill => skill.id), [2, 1, 3]);
    assert.equal(reordered[1], skills[0]);
    assert.deepEqual(skills.map(skill => skill.id), [1, 2, 3]);
});

test('skills can move backward and across several positions', () => {
    assert.deepEqual(reorderSkills(skills, 3, 1).map(skill => skill.id), [3, 1, 2]);
    assert.deepEqual(reorderSkills(skills, 1, 3).map(skill => skill.id), [2, 3, 1]);
});

test('foreign, identical and different-section drops do not change order', () => {
    assert.equal(reorderSkills(skills, 1, 1), null);
    assert.equal(reorderSkills(skills, 4, 1), null);
    assert.equal(reorderSkills(skills, 1, 4), null);
    assert.equal(reorderSkills([...skills, { id: 4, support: true }], 1, 4), null);
});
