<?php

declare(strict_types=1);

namespace App\Modules\Event\Application\Appearances;

final class AppearancePlayerGrammar
{
    /** @param array<string, string> $variant @return array<string, string> */
    public static function normalizeItemSuccess(array $variant): array
    {
        $legacyForms = [
            'ru' => [
                ':player поднял' => ':player :player_pick',
                ':player нашёл' => ':player :player_find',
                'Что именно он взял, станет ясно потом.' => 'Что именно теперь у :player, станет ясно потом.',
                'Пусть носит его с честью, раз уж Вечность его выбрала.' => 'Пусть носит этот дар с честью: Вечность уже сделала свой выбор.',
            ],
            'uk' => [
                ':player підняв' => ':player :player_pick',
                ':player знайшов' => ':player :player_find',
                'Що саме він узяв, стане зрозуміло згодом.' => 'Що саме тепер у руках у :player, стане зрозуміло згодом.',
                'Нехай носить його з честю, якщо вже Вічність його обрала.' => 'Нехай носить цей дар із честю: Вічність уже зробила свій вибір.',
            ],
        ];

        foreach ($legacyForms as $locale => $replacements) {
            if (isset($variant[$locale])) {
                $variant[$locale] = strtr($variant[$locale], $replacements);
            }
        }

        return $variant;
    }

    /** @return array{':player_pick': string, ':player_find': string} */
    public static function tokens(?string $sex, string $locale): array
    {
        $female = $sex === 'female';

        return $locale === 'uk'
            ? [
                ':player_pick' => $female ? 'підняла' : 'підняв',
                ':player_find' => $female ? 'знайшла' : 'знайшов',
            ]
            : [
                ':player_pick' => $female ? 'подняла' : 'поднял',
                ':player_find' => $female ? 'нашла' : 'нашёл',
            ];
    }
}
