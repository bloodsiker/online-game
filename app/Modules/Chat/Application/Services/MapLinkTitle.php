<?php

declare(strict_types=1);

namespace App\Modules\Chat\Application\Services;

use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use Illuminate\Support\Facades\Cache;

class MapLinkTitle
{
    public static function hosts(): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn ($host): string => strtolower((string) $host),
            [...config('chat.internal_link_hosts', []), parse_url(url('/'), PHP_URL_HOST), parse_url(config('app.url'), PHP_URL_HOST)],
        ))));
    }

    public static function resolve(string $escapedUrl): ?string
    {
        $url = parse_url(html_entity_decode($escapedUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (! is_array($url) || ! in_array(strtolower($url['host'] ?? ''), self::hosts(), true)
            || ! preg_match('~^/map/([a-z0-9_-]+)$~i', $url['path'] ?? '', $matches)) {
            return null;
        }

        parse_str($url['query'] ?? '', $query);
        $locationId = filter_var($query['highlight_location'] ?? $url['fragment'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;

        return Cache::remember('chat:map-link:v5:'.app()->getLocale().':'.$matches[1].':'.($locationId ?? 0), now()->addMinutes(5),
            static function () use ($matches, $locationId): ?string {
                $map = Map::query()->where('slug', $matches[1])->first();

                return $map ? self::label($map, $locationId) : null;
            });
    }

    public static function label(Map $map, ?int $locationId = null): string
    {
        $location = $locationId ? Location::query()->with('map:id,name')->find($locationId, ['id', 'name', 'map_id']) : null;
        if ($location?->map) {
            $map = $location->map;
        } else {
            $location = null;
        }
        $label = __('Карта «:map»', ['map' => (string) $map->name]);

        return $location ? $label.' - '.$location->name.' ('.$location->id.')' : $label;
    }
}
