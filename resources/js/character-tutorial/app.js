import './style.css';

const card = document.getElementById('character-tutorial');
const highlight = document.getElementById('character-tutorial-highlight');
const resume = document.getElementById('character-tutorial-resume');
const menu = document.getElementById('menu-frame');
const game = document.getElementById('game-frame');
const points = document.getElementById('pts-modal');
const pointsContent = document.getElementById('pts-modal-content');
const status = card.querySelector('[data-tutorial-status]');
const actions = Object.fromEntries(Array.from(card.querySelectorAll('[data-action]'), button => [button.dataset.action, button]));
let paused = false;
let savedPoints = false;
let finished = false;
let saving = false;
let frameRequest;
let gameDocument;
let menuRetries = 40;
let menuTargetKey = '';

window.updateCharacterTutorialMenu = rect => {
    if (paused || finished || gameDocument?.getElementById('character-primary-stats')) return;
    const key = rect && [rect.step, rect.x, rect.y, rect.width, rect.height].map(value =>
        typeof value === 'number' ? Math.round(value) : value).join(',');
    if (key === menuTargetKey) return;
    menuTargetKey = key;
    schedule();
};

function frameRect(frame, rect) {
    const viewport = frame.getBoundingClientRect();
    const left = Math.max(viewport.left, viewport.left + rect.left);
    const top = Math.max(viewport.top, viewport.top + rect.top);
    const right = Math.min(viewport.right, viewport.left + rect.right);
    const bottom = Math.min(viewport.bottom, viewport.top + rect.bottom);

    return right > left && bottom > top ? new DOMRect(left, top, right - left, bottom - top) : null;
}

function locateStep() {
    const heading = gameDocument?.getElementById('character-primary-stats');
    if (savedPoints) return ['done', heading && frameRect(game, heading.getBoundingClientRect())];
    if (points.dataset.mode === 'points' && points.getClientRects().length) {
        return ['points', pointsContent.getBoundingClientRect()];
    }
    if (heading) {
        const allocation = gameDocument.querySelector('#character-allocation .char-freepoints a');
        return [allocation ? 'allocate' : 'view', frameRect(game, (allocation || heading).getBoundingClientRect())];
    }

    const rect = menu.contentDocument?.defaultView.characterTutorialMenuRect?.();
    return [rect?.step || 'menu', rect && frameRect(menu, rect)];
}

function placeCard(step, rect) {
    const gap = 12;
    const width = document.documentElement.clientWidth;
    const height = document.documentElement.clientHeight;
    const cardWidth = card.offsetWidth;
    const cardHeight = card.offsetHeight;
    let left = width - cardWidth - gap;
    let top = 95;

    if (rect) {
        if (step === 'menu' || step === 'submenu') {
            left = rect.left;
            top = Math.max(top, rect.bottom + gap);
        } else if (rect.right + gap + cardWidth <= width) {
            left = rect.right + gap;
            top = rect.top + (rect.height - cardHeight) / 2;
        } else if (rect.left - gap >= cardWidth) {
            left = rect.left - gap - cardWidth;
            top = rect.top + (rect.height - cardHeight) / 2;
        } else {
            left = rect.left;
            top = rect.bottom + gap + cardHeight <= height || rect.top < cardHeight + gap
                ? rect.bottom + gap : rect.top - gap - cardHeight;
        }
    }

    card.style.left = `${Math.max(gap, Math.min(left, width - cardWidth - gap))}px`;
    card.style.top = `${Math.max(gap, Math.min(top, height - cardHeight - gap))}px`;
}

function show() {
    if (paused || finished) return;

    const [step, rect] = locateStep();
    card.querySelectorAll('[data-step]').forEach(message => { message.hidden = message.dataset.step !== step; });
    actions.open.hidden = step !== 'menu' && step !== 'submenu';
    actions.finish.hidden = step !== 'view' && step !== 'done';
    actions.later.hidden = actions.skip.hidden = step === 'done';
    card.hidden = false;
    if (card.showPopover && !card.matches(':popover-open')) card.showPopover();

    highlight.hidden = false;
    highlight.dataset.step = step;
    highlight.toggleAttribute('data-has-target', Boolean(rect));
    if (rect) {
        highlight.style.setProperty('--target-left', `${rect.left}px`);
        highlight.style.setProperty('--target-top', `${rect.top}px`);
        highlight.style.setProperty('--target-width', `${rect.width}px`);
        highlight.style.setProperty('--target-height', `${rect.height}px`);
    } else if (step === 'menu' && menuRetries > 0) {
        menuRetries--;
        setTimeout(schedule, 100);
    }
    placeCard(step, rect);
}

function schedule() {
    if (paused || finished || frameRequest) return;
    frameRequest = requestAnimationFrame(() => {
        frameRequest = undefined;
        show();
    });
}

function hide() {
    if (card.hidePopover && card.matches(':popover-open')) card.hidePopover();
    card.hidden = highlight.hidden = true;
}

const allocationObserver = new MutationObserver(schedule);
const resizeObserver = new ResizeObserver(schedule);
const visibilityObserver = new MutationObserver(schedule);

function watchGame() {
    gameDocument?.removeEventListener('scroll', schedule, true);
    allocationObserver.disconnect();
    gameDocument = game.contentDocument;
    gameDocument?.addEventListener('scroll', schedule, true);
    const allocation = gameDocument?.getElementById('character-allocation');
    if (allocation) allocationObserver.observe(allocation, { childList: true, subtree: true });
    schedule();
}

async function finish(close) {
    if (saving) return;
    if (!finished) {
        saving = true;
        status.textContent = '';
        try {
            const response = await window.GameActionRequest.request(card.dataset.finishUrl, {
                method: 'POST',
                headers: { Accept: 'application/json' },
            });
            if (!response.ok || !(await response.json()).ok) throw new Error();
            finished = true;
            gameDocument?.removeEventListener('scroll', schedule, true);
            allocationObserver.disconnect();
            resizeObserver.disconnect();
            visibilityObserver.disconnect();
        } catch {
            status.textContent = card.dataset.error;
            schedule();
            return;
        } finally {
            saving = false;
        }
    }
    if (close) {
        hide();
        resume.hidden = true;
    }
}

actions.open.addEventListener('click', () => menu.contentDocument?.defaultView.processMenu?.('m_character'));
actions.finish.addEventListener('click', () => finish(true));
actions.skip.addEventListener('click', () => finish(true));
actions.later.addEventListener('click', () => {
    paused = true;
    hide();
    resume.hidden = false;
    resume.focus();
});
resume.addEventListener('click', () => {
    paused = false;
    resume.hidden = true;
    menuRetries = 40;
    show();
    card.querySelector('button:not([hidden])')?.focus();
});

window.addEventListener('character-stat-points-saved', () => {
    if (finished) return;
    savedPoints = true;
    show();
    finish(paused);
});
menu.addEventListener('load', schedule);
game.addEventListener('load', watchGame);
window.addEventListener('resize', schedule);
resizeObserver.observe(game);
resizeObserver.observe(menu);
resizeObserver.observe(pointsContent);
visibilityObserver.observe(points, { attributes: true, attributeFilter: ['style', 'data-mode'] });
watchGame();
