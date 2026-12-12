@php
    $entrance = \App\Modules\Location\Infrastructure\Persistence\Models\Location::query()->with('map')->findOrFail(2073);
@endphp
@include('maps.base.map', [
    'mapTitle' => 'Подземные ходы',
    'mapFrameView' => 'maps.subcity.underground_passages.frame',
    'mapDataFile' => 'underground_passages.php',
    'mapAreaId' => 2083,
    'mapAreaLabel' => 'Подземные ходы',
    'mapPassages' => [
        ['from' => 2083, 'direction' => '↑', 'slug' => $entrance->map->slug, 'location' => 2073, 'label' => (string) $entrance->map->name],
        ['from' => 2261, 'direction' => '↓', 'slug' => 'NCL7EkjnSc', 'location' => 2262, 'label' => 'Бездна Пепла'],
    ],
])
