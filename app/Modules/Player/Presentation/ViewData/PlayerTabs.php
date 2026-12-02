<?php

declare(strict_types=1);

namespace App\Modules\Player\Presentation\ViewData;

/** Вкладки страниц персонажа (Персонаж, Профессии, Книга заклинаний, Слоты, Репутации, Влияние) для Vue. */
final class PlayerTabs
{
    /** @return list<array{group: string, label: string, url: string, active: bool}> */
    public static function items(string $activeGroup): array
    {
        $tabs = [
            ['character', route('character', ['group' => 'character']), __('Персонаж')],
            ['professions', route('character.professions'), __('Профессии')],
            ['magic_skill', route('magic_skill', ['group' => 'magic_skill']), __('Книга заклинаний')],
            ['slots', route('slots', ['group' => 'slots']), __('Слоты')],
            ['reputation', route('reputation.list', ['group' => 'reputation']), __('Репутации')],
            ['influence', route('character.influence'), __('Влияние')],
        ];

        return array_map(
            static fn (array $tab): array => ['group' => $tab[0], 'url' => $tab[1], 'label' => $tab[2], 'active' => $tab[0] === $activeGroup],
            $tabs,
        );
    }
}
