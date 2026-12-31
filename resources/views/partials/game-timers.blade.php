{{--
    Общие таймеры для обычных (не модульных) скриптов страниц — та же логика, что resources/js/shared/timers.js.
    gameEverySecond(fn) — один секундный интервал на документ, в скрытой вкладке не тикает, при возврате сразу догоняет.
    gameVisiblePoll(fn, ms) — опрос сервера, который не ходит в сеть из скрытой вкладки.
--}}
<script>
    (function () {
        if (window.gameEverySecond) return;
        var subscribers = [];
        var timer = null;
        function run() {
            if (document.hidden) return;
            subscribers.slice().forEach(function (fn) {
                try { fn(); } catch (error) { console.error(error); }
            });
        }
        document.addEventListener('visibilitychange', function () { if (!document.hidden) run(); });
        window.gameEverySecond = function (fn) {
            subscribers.push(fn);
            if (timer === null) timer = window.setInterval(run, 1000);
            return function () {
                subscribers = subscribers.filter(function (item) { return item !== fn; });
                if (subscribers.length === 0 && timer !== null) { window.clearInterval(timer); timer = null; }
            };
        };
        window.gameVisiblePoll = function (fn, ms) {
            var lastRun = Date.now();
            function poll() {
                if (document.hidden) return;
                lastRun = Date.now();
                fn();
            }
            var id = window.setInterval(poll, ms);
            function onVisible() { if (!document.hidden && Date.now() - lastRun >= ms) poll(); }
            document.addEventListener('visibilitychange', onVisible);
            return function () { window.clearInterval(id); document.removeEventListener('visibilitychange', onVisible); };
        };
    })();
</script>
