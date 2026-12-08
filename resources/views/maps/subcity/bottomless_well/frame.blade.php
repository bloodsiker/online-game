{{-- Арена узкая: центрируем сетку и держим ширину рамки, как у обычных карт, чтобы блоки ниже не сжимались. --}}
<div style="min-width: 640px; display: flex; justify-content: center;">
    @include('maps.partials.grid', ['mapFolder' => 'subcity/bottomless_well'])
</div>
