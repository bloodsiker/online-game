@php
    $parentMap = \App\Modules\Location\Infrastructure\Persistence\Models\Map::query()
        ->where('folder', 'subcity/underground_passages')->firstOrFail();
@endphp
@include('maps.base.map', [
    'mapTitle' => 'Бездна Пепла',
    'mapFrameView' => 'maps.subcity.deep_halls.frame',
    'mapDataFile' => 'deep_halls.php',
    'mapPassageFromId' => 2262,
    'mapPassageDirection' => '↑',
    'mapPassageTargetSlug' => $parentMap->slug,
    'mapPassageTargetLocationId' => 2261,
    'mapPassageTargetLabel' => (string) $parentMap->name,
])
