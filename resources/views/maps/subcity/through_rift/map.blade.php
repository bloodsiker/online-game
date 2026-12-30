@include('maps.base.map', [
    'mapTitle' => 'Сквозной Разлом',
    'mapFrameView' => 'maps.subcity.through_rift.frame',
    'mapDataFile' => 'through_rift.php',
    'mapAreaId' => 3062,
    'mapAreaLabel' => 'Сквозной Разлом',
    'mapPassages' => [
        ['from' => 3062, 'direction' => '↓', 'slug' => 'gB2ZCmgTJl', 'location' => 2072, 'label' => 'Пепельные Глубины'],
        ['from' => 3171, 'direction' => '↑', 'slug' => 'FrzVal3181', 'location' => 3181, 'label' => 'Долина Застывших Огней'],
    ],
])
