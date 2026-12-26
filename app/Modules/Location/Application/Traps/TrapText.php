<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Traps;

use App\Modules\Location\Infrastructure\Persistence\Models\LocationTrap;

/** Тексты ловушки из config (`key` / `key_uk`) с подстановкой :плейсхолдеров; пусто — стандартный текст. */
final class TrapText
{
    /** @param array<string, int|string> $replace */
    public static function message(LocationTrap $trap, string $key, string $default, array $replace = []): string
    {
        $custom = app()->getLocale() === 'uk' ? trim((string) $trap->setting($key.'_uk', '')) : '';
        $custom = $custom !== '' ? $custom : trim((string) $trap->setting($key, ''));
        $replace = array_map('strval', $replace);

        if ($custom === '') {
            return __($default, $replace);
        }

        return strtr($custom, array_combine(array_map(static fn (string $name): string => ':'.$name, array_keys($replace)), $replace) ?: []);
    }

    public static function warning(LocationTrap $trap): string
    {
        $text = app()->getLocale() === 'uk' ? trim((string) $trap->setting('warning_uk', '')) : '';

        return $text !== '' ? $text : trim((string) $trap->setting('warning', ''));
    }
}
