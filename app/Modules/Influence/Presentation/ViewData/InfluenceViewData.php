<?php

declare(strict_types=1);

namespace App\Modules\Influence\Presentation\ViewData;

use Illuminate\Support\Collection;

final class InfluenceViewData
{
    public static function cards(Collection $influences): array
    {
        return $influences->map(function ($entry): array {
            $map = $entry->map;
            $current = $entry->currentLevel;
            $next = $entry->nextLevel;
            $points = (int) $entry->influence;
            $min = (int) ($current?->required_influence ?? 0);
            $max = (int) ($next?->required_influence ?? $points);

            return [
                'id' => $entry->map_id,
                'name' => $map?->name ?? __('Карта удалена'),
                'detailsUrl' => $map ? route('character.influence.show', $map) : null,
                'mapUrl' => $map?->slug ? route('map.public', ['slug' => $map->slug]) : null,
                'level' => $current?->name ?? __('Без уровня'),
                'medal' => $current?->medal?->iconUrl(),
                'medalLabel' => $current?->medal?->description ?? $current?->name ?? __('Медаль ещё не получена'),
                'next' => self::next($next),
                'points' => $points,
                'percent' => $next && $max > $min ? min(100, (int) round(max(0, $points - $min) * 100 / ($max - $min))) : 100,
            ];
        })->values()->all();
    }

    public static function detail(array $page): array
    {
        return [
            'map' => $page['map']->name,
            'points' => $page['influence'],
            'percent' => $page['progressPercent'],
            'next' => self::next($page['nextLevel']),
            'back' => route('character.influence'),
            'levels' => $page['levels']->map(function ($level) use ($page): array {
                $medal = $level->medal;

                return [
                    'id' => $level->id,
                    'number' => $level->level,
                    'name' => $level->name,
                    'required' => $level->required_influence,
                    'current' => $page['currentLevel']?->id === $level->id,
                    'reached' => $page['influence'] >= $level->required_influence,
                    'medal' => $medal ? ['name' => $medal->name, 'description' => $medal->description, 'image' => $medal->iconUrl()] : null,
                    'bonuses' => $level->bonuses->map(fn ($bonus) => ['label' => $bonus->bonus_type->label(), 'value' => (float) $bonus->value])->values()->all(),
                    'stats' => $medal?->stats->map(fn ($stat) => ['label' => $stat->stat_type->label(), 'value' => (float) $stat->value, 'percent' => $stat->is_percent])->values()->all() ?? [],
                    'rewards' => $level->rewards->map(function ($reward): array {
                        $item = $reward->reward_type->value === 'item' ? $reward->item : null;

                        return [
                            'label' => $item?->name ?? $reward->reward_type->label(),
                            'value' => $reward->amount,
                            'url' => $item ? route('items.info.share', ['id' => $item->id]) : null,
                        ];
                    })->values()->all(),
                ];
            })->values()->all(),
        ];
    }

    private static function next($level): ?array
    {
        return $level ? ['name' => $level->name, 'required' => (int) $level->required_influence] : null;
    }
}
