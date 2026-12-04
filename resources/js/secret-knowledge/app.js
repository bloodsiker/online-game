import { createApp, defineComponent, h, ref, onMounted, onBeforeUnmount } from 'vue';
import KnowledgePage from './KnowledgePage.vue';

const root = document.getElementById('secret-knowledge-app');
const data = document.getElementById('secret-knowledge-data');

if (root && data) {
    const initialPage = JSON.parse(data.textContent);
    const app = createApp(defineComponent({
        setup() {
            const page = ref(initialPage);
            const loading = ref(false);
            let requestId = 0;

            async function navigate(url, { push = true } = {}) {
                if (loading.value || !url || new URL(url, window.location.href).pathname === window.location.pathname) return;
                const id = ++requestId;
                loading.value = true;
                try {
                    const response = await fetch(url, {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const result = await response.json();
                    if (id !== requestId) return;
                    page.value = result.page;
                    if (result.tooltips) {
                        const script = document.createElement('script');
                        script.textContent = result.tooltips;
                        document.body.append(script);
                    }
                    if (push) window.history.pushState({ secretKnowledge: true }, '', url);
                } catch {
                    window.location.assign(url);
                } finally {
                    if (id === requestId) loading.value = false;
                }
            }

            function click(event) {
                const anchor = event.target.closest('a[href]');
                if (!anchor || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                const url = new URL(anchor.href, window.location.href);
                if (url.origin !== window.location.origin || ![page.value.urls.index, page.value.urls.rules].some(path => new URL(path, window.location.href).pathname === url.pathname)) return;
                event.preventDefault();
                navigate(url.href);
            }

            function popstate() {
                navigate(window.location.href, { push: false });
            }

            onMounted(() => {
                root.addEventListener('click', click);
                window.addEventListener('popstate', popstate);
            });
            onBeforeUnmount(() => {
                root.removeEventListener('click', click);
                window.removeEventListener('popstate', popstate);
            });

            return () => h(KnowledgePage, { page: page.value, key: page.value.kind });
        },
    }));
    app.mount(root);
}
