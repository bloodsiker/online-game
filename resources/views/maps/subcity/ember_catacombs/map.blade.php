@include('maps.base.map', [
    'mapTitle' => 'Катакомбы Застывшего Пепла',
    'mapFrameView' => 'maps.subcity.ember_catacombs.frame',
    'mapDataFile' => 'ember_catacombs.php',
    'mapAreaId' => 3425,
    'mapAreaLabel' => 'Катакомбы Застывшего Пепла',
    'mapPassages' => [
        ['from' => 3425, 'direction' => '↑', 'slug' => 'FrzVal3181', 'location' => 3410, 'label' => 'Долина Застывших Огней'],
        ['from' => 3710, 'direction' => '↓', 'slug' => 'EmbLow3741', 'location' => 3741, 'label' => 'Нижние Катакомбы Застывшего Пепла'],
    ],
])
