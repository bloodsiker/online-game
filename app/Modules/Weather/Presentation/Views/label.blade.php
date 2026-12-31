@php
    $weatherService = app(\App\Modules\Weather\Application\Services\WeatherService::class);
    $weatherRow = $weatherService->currentForLocation((int) $locationId);
    // Погода + премиум «Скорость передвижения»
    $weatherMoveMs = app(\App\Modules\Location\Application\Services\MoveCooldown::class)->durationMs((int) auth()->id(), (int) $locationId);
@endphp
<span hidden data-location-cooldown="{{ $weatherMoveMs }}"
      data-weather-effect="{{ $weatherRow?->weather !== null && auth()->check() && app(\App\Modules\User\Application\Services\GameSettingsService::class)->get((int) auth()->id())['weather_effects']
          ? $weatherRow->weather->value
          : '' }}"></span>
@if($weatherRow !== null && $weatherRow->weather !== null)
    @php
        $weatherType = $weatherRow->weather;
        $weatherMessage = $weatherType->description().' '.$weatherType->effectText();
    @endphp
    <a href="#"
       class="weather-label"
       style="color: {{ $weatherType->isGood() ? '#1f7a1f' : '#b80000' }}; font-weight: bold; text-decoration: none; cursor: pointer;"
       title="{{ __('Погода') }}: {{ $weatherType->label() }}"
       onclick="parent.openGameMessageModal({ title: @js(__('Погода').': '.$weatherType->label()), message: @js($weatherMessage) }); return false;">({{ $weatherType->label() }})</a>
@endif
