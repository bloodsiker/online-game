<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Игра открывается по двум доменам (eternum-rpg.com и eternum-rpg.online). Адреса для поисковиков — canonical, og:url,
 * hreflang, sitemap — должны всегда вести на основной домен (APP_URL), иначе второй домен считается копией сайта.
 */
final class CanonicalUrl
{
    /**
     * Переписывает на основной домен только адреса текущего хоста запроса: чужие (CDN, внешние картинки) не трогает,
     * а на основном домене и в локальной разработке (хост запроса = хост APP_URL) возвращает адрес как есть.
     */
    public static function rebase(?string $absolute): ?string
    {
        if ($absolute === null) {
            return null;
        }

        $primaryHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $parts = parse_url($absolute);
        if ($parts === false || empty($parts['host']) || $parts['host'] !== request()->getHost() || $parts['host'] === $primaryHost) {
            return $absolute;
        }

        return rtrim((string) config('app.url'), '/').($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}
