export function reorderSkills(skills, sourceId, targetId) {
    const source = skills.find(skill => skill.id === sourceId);
    const targetIndex = skills.findIndex(skill => skill.id === targetId);
    const target = skills[targetIndex];
    if (!source || !target || source.id === target.id || source.support !== target.support) return null;

    const reordered = skills.filter(skill => skill.id !== sourceId);
    reordered.splice(targetIndex, 0, source);
    return reordered;
}
