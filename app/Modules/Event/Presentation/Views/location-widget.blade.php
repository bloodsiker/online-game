@vite('resources/js/location-events/app.js')
<div id="local-events-host"></div>
<script id="local-events-data" type="application/json">{!! \Illuminate\Support\Js::encode([
    'initialEvents' => $locationEvents,
    'refreshUrl' => route('events.location'),
    'labels' => __('local-events'),
]) !!}</script>
