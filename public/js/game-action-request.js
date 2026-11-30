(() => {
    const actionPath = /^\/(?:location\/(?:move|gate)\/[^/]+|fight\/attack\/(?:monster\/\d+|\d+\/\d+\/\d+)|clan-boss\/battle\/\d+\/attack\/\d+\/\d+)$/;
    const idleBeforeTokenCheck = 60_000;
    let lastFormSubmission = Date.now();
    let tokenRefresh = null;
    let waitingToSubmit = false;

    function sameOriginUrl(value) {
        try {
            const url = new URL(value, window.location.href);
            return url.origin === window.location.origin && !url.username && !url.password ? url : null;
        } catch {
            return null;
        }
    }

    function csrfMeta() {
        return document.querySelector('meta[name="csrf-token"]');
    }

    function submit(url, target = '_self') {
        const action = sameOriginUrl(url);
        if (!action || !csrfMeta()?.content || waitingToSubmit) return false;

        if (!tokenRefresh && Date.now() - lastFormSubmission < idleBeforeTokenCheck) {
            submitForm(action, target);
            return true;
        }

        const targetWindow = target === '_self' ? window : window.frames?.[target];
        const targetDocument = targetWindow?.document;
        waitingToSubmit = true;
        refreshToken().then(refreshed => {
            if (!refreshed) {
                window.gameSessionGuard?.check();
                return;
            }
            if (targetWindow?.document === targetDocument) submitForm(action, target);
        }).catch(() => {
            // Leave the frame in place if the token could not be refreshed.
        }).finally(() => { waitingToSubmit = false; });

        return true;
    }

    function submitForm(action, target) {
        lastFormSubmission = Date.now();
        const form = document.createElement('form');
        form.method = 'post';
        form.action = action.href;
        form.target = target;
        form.hidden = true;

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = csrfMeta().content;
        form.append(token);
        document.body.append(form);
        form.submit();
        form.remove();
    }

    function refreshToken() {
        if (tokenRefresh) return tokenRefresh;

        tokenRefresh = fetch('/player/csrf-token', {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        }).then(async response => {
            if (!response.ok) return false;

            const { token } = await response.json();
            const meta = csrfMeta();
            if (typeof token !== 'string' || !token || !meta) return false;

            meta.content = token;
            return true;
        }).finally(() => { tokenRefresh = null; });

        return tokenRefresh;
    }

    async function request(url, { refreshWhenIdle = false, ...options } = {}) {
        const action = sameOriginUrl(url);
        if (!action) throw new TypeError('Invalid game action URL');

        const headers = new Headers(options.headers);
        const send = () => {
            headers.set('X-CSRF-TOKEN', csrfMeta()?.content || '');
            return fetch(action.href, { ...options, headers, credentials: 'same-origin', redirect: 'error' });
        };
        if (refreshWhenIdle && (tokenRefresh || Date.now() - lastFormSubmission >= idleBeforeTokenCheck)) {
            if (!await refreshToken()) throw new Error('Could not refresh the game session');
        }
        if (refreshWhenIdle) lastFormSubmission = Date.now();
        const response = await send();
        if (response.status !== 419 || !await refreshToken()) return response;

        return send();
    }

    window.GameActionRequest = {
        sameOriginUrl,
        isAction: url => actionPath.test(sameOriginUrl(url)?.pathname ?? ''),
        submit,
        request,
    };
})();
