(function (root) {
    'use strict';

    // Одна очередь на корзину: ответы разных строк не перезаписывают итог вразнобой.
    function createQueue(options) {
        const dirty = new Map();
        let timer = null;
        let pending = null;

        function flush() {
            root.clearTimeout(timer);
            timer = null;
            if (pending) return pending;

            pending = (async function () {
                while (dirty.size) {
                    const [id, quantity] = dirty.entries().next().value;
                    const response = await options.send(id, quantity);
                    if (dirty.get(id) === quantity) dirty.delete(id);
                    if (options.onSaved) options.onSaved(id, response);
                }
            })().finally(function () { pending = null; });

            return pending;
        }

        return {
            set: function (id, quantity) {
                dirty.set(id, quantity);
                root.clearTimeout(timer);
                timer = root.setTimeout(function () {
                    flush().catch(options.onError || function () {});
                }, 300);
            },
            flush: flush
        };
    }

    root.createShopCartQuantityQueue = createQueue;
})(typeof window === 'undefined' ? globalThis : window);
