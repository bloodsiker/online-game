<?php

// Сетка карты «Заречье» по изображению пользователя.
// bt/br/bb/bl отмечают стены; соседние клетки без общей стены соединены.
return [
    'rows' => 13,
    'first_row' => 0,
    'columns' => 16,
    'first_column' => 0,
    'entries' => [
        [1705, 'east', '1p0OH76', 35],
    ],
    'default_area' => 'main',
    'areas' => [
        'main' => [
            'label' => 'Заречье',
            'color' => 'rgba(210, 221, 230, 0.65)',
            'show_in_legend' => false,
        ],
        'stone' => [
            'label' => 'Каменистый проход',
            'color' => 'rgba(233,233,233,0.6)',
        ],
        'shore' => [
            'label' => 'Мост',
            'color' => 'rgba(235,224,184,0.6)',
        ],
        'city' => [
            'label' => 'Заречье',
            'color' => 'rgba(255, 247, 205, 0.6)',
        ],
        'river' => [
            'label' => 'Река',
            'color' => 'rgba(205,235,255,0.6)',
        ],
    ],
    // Заливка пустых клеток: три клетки справа от 1715–1711.
    'empty_areas' => [
        1 => [11 => 'river', 12 => 'river', 13 => 'river'],
        2 => [11 => 'river', 12 => 'river', 13 => 'river'],
        3 => [11 => 'river', 12 => 'river', 13 => 'river'],
        4 => [11 => 'river', 12 => 'river', 13 => 'river'],
        5 => [11 => 'river', 12 => 'river', 13 => 'river'],
        7 => [11 => 'river', 12 => 'river', 13 => 'river'],
        8 => [11 => 'river', 12 => 'river', 13 => 'river'],
        9 => [11 => 'river', 12 => 'river', 13 => 'river'],
        10 => [11 => 'river', 12 => 'river', 13 => 'river'],
        11 => [11 => 'river', 12 => 'river', 13 => 'river'],
    ],
    // Формат клетки: [location_id, стены, область].
    'cells' => [
        1 => [
            10 => [1715, 'bt br bl', 'stone'],
        ],
        2 => [
            5 => [1730, 'bt bl', 'city'], 6 => [1729, 'bt br', 'city'],
            10 => [1714, 'br bl', 'stone'],
        ],
        3 => [
            5 => [1731, 'bl', 'city'], 6 => [1728, 'br', 'city'],
            10 => [1713, 'br bl', 'stone'],
        ],
        4 => [
            3 => [1736, 'bt bl', 'city'], 4 => [1735, 'bt br', 'city', ['label' => 'Торговец Освальд']],
            5 => [1732, 'bl', 'city'], 6 => [1727, 'br', 'city'],
            7 => [1724, 'bt bl', 'city'], 8 => [1723, 'bt br', 'city'],
            10 => [1712, 'br bl', 'stone'],
        ],
        5 => [
            2 => [1756, 'bt br bl', 'city'], 3 => [1737, 'bl', 'city'],
            4 => [1734, 'bb', 'city'], 5 => [1733, 'bb', 'city'], 6 => [1726, 'bb', 'city'],
            7 => [1725, 'bb', 'city'], 8 => [1722, 'br', 'city'],
            10 => [1711, 'br bl', 'stone'],
        ],
        6 => [
            1 => [1758, 'bt bb bl', 'city', ['label' => 'Кариндор']], 2 => [1755, '', 'city'], 3 => [1738, 'br', 'city'],
            8 => [1721, 'bl', 'city'], 9 => [1710, 'bt bb', 'stone'], 10 => [1709, '', 'stone'],
            11 => [1708, 'bt bb', 'shore'], 12 => [1707, 'bt bb', 'shore'],
            13 => [1706, 'bt bb', 'shore'], 14 => [1705, 'bt bb', 'stone'],
        ],
        7 => [
            2 => [1757, 'br bb bl', 'city'], 3 => [1739, 'bl', 'city'],
            4 => [1742, 'bt', 'city'], 5 => [1743, 'bt', 'city'], 6 => [1750, 'bt', 'city'],
            7 => [1751, 'bt', 'city'], 8 => [1754, 'br', 'city'],
            10 => [1716, 'br bl', 'stone'],
        ],
        8 => [
            3 => [1740, 'bb bl', 'city'], 4 => [1741, 'br bb', 'city', ['label' => 'Кладоискатель']],
            5 => [1744, 'bl', 'city'], 6 => [1749, 'br', 'city'],
            7 => [1752, 'bb bl', 'city'], 8 => [1753, 'br bb', 'city'],
            10 => [1717, 'br bl', 'stone'],
        ],
        9 => [
            5 => [1745, 'bl', 'city'], 6 => [1748, 'br', 'city'],
            10 => [1718, 'br bl', 'stone'],
        ],
        10 => [
            5 => [1746, 'bb bl', 'city'], 6 => [1747, 'br bb', 'city'],
            10 => [1719, 'br bl', 'stone'],
        ],
        11 => [
            10 => [1720, 'br bb bl', 'stone'],
        ],
    ],
];
