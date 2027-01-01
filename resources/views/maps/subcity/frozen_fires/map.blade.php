@include('maps.base.map', [
    'mapTitle' => 'Долина Застывших Огней',
    'mapFrameView' => 'maps.subcity.frozen_fires.frame',
    'mapDataFile' => 'frozen_fires.php',
    'mapAreaId' => 3181,
    'mapAreaLabel' => 'Долина Застывших Огней',
    'mapPassages' => [
        ['from' => 3181, 'direction' => '↓', 'slug' => 'ThRift3062', 'location' => 3171, 'label' => 'Сквозной Разлом'],
        ['from' => 3410, 'direction' => '↓', 'slug' => 'EmbCat3425', 'location' => 3425, 'label' => 'Катакомбы Застывшего Пепла'],
    ],
])
