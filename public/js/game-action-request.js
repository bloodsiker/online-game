(() => {
    const actionPath = /^\/(?:location\/(?:move|gate)\/[^/]+|fight\/attack\/(?:monster\/\d+|\d+\/\d+\/\d+)|clan-boss\/battle\/\d+\/attack\/\d+\/\d+)$/;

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
        const csrf = csrfMeta()?.content;

        if (!action || !csrf) return false;

        const form = document.createElement('form');
        form.method = 'post';
        form.action = action.href;
        form.target = target;
        form.hidden = true;

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = csrf;
        form.append(token);
        document.body.append(form);
        form.submit();
        form.remove();

        return true;
    }

    let tokenRefresh = null;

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

    async function request(url, options = {}) {
        const action = sameOriginUrl(url);
        if (!action) throw new TypeError('Invalid game action URL');

        const headers = new Headers(options.headers);
        const send = () => {
            headers.set('X-CSRF-TOKEN', csrfMeta()?.content || '');
            return fetch(action.href, { ...options, headers, credentials: 'same-origin', redirect: 'error' });
        };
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
