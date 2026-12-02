<?php

declare(strict_types=1);

namespace App\Modules\Event\Presentation\ViewData;

use App\Modules\Event\Domain\Enums\WorldEventObjectiveType;
use App\Modules\Event\Infrastructure\Persistence\Models\WorldEventRun;

final class EventsViewData
{
    public static function card(array $card): array
    {
        $event = $card['event'];
        $run = $card['run'];
        $stage = $card['stage'];
        $collect = $stage?->objective_type === WorldEventObjectiveType::COLLECT;
        $targets = ($stage?->targets ?? collect())->map(function ($target) use ($collect): ?array {
            $model = $collect ? $target->item : $target->monster;

            return $model ? [
                'id' => $model->id,
                'name' => $model->name,
                'image' => $model->image,
                'url' => route($collect ? 'items.info.share' : 'info.monster.catalog', ['id' => $model->id]),
            ] : null;
        })->filter()->values()->all();

        return [
            'id' => $event->id,
            'title' => $event->title,
            'descriptionHtml' => $event->description,
            'image' => $event->image ?: ($targets[0]['image'] ?? null),
            'favorite' => $card['isFavorite'],
            'favoriteUrl' => route('events.favorite', $event),
            'runId' => $run?->id,
            'stageId' => $stage?->id,
            'stagePosition' => $stage?->position,
            'stageCount' => $card['stageCount'],
            'collect' => $collect,
            'targets' => $targets,
            'map' => $event->map?->name,
            'mapUrl' => $event->map?->slug ? route('map.public', ['slug' => $event->map->slug]) : null,
            'locations' => $event->locations->map(fn ($location) => $location->name.' ['.$location->id.']')->join(', '),
            'influenceName' => $event->influence_name ?: ($event->influenceMap?->name ?? $event->map?->name),
            'mapInfluence' => $card['mapInfluence'],
            'influencePerItem' => $stage?->influence_per_item,
            'isActive' => $run && $stage && $run->status === WorldEventRun::STATUS_ACTIVE && $run->ends_at->isFuture(),
            'startsAt' => $event->next_start_at?->timestamp,
            'startLabel' => $event->next_start_at?->format('d.m.Y H:i:s'),
            'endsAt' => $run?->ends_at->timestamp,
            'endLabel' => $run?->ends_at->format('d.m.Y H:i:s'),
            'finishedAt' => ($run?->finished_at ?? $run?->ends_at)?->format('d.m.Y H:i'),
            'globalLimit' => (int) $stage?->global_limit,
            'playerLimit' => (int) $stage?->player_limit,
            'collected' => (int) $run?->collected_count,
            'playerProgress' => $card['progress'],
            'globalPercent' => $card['globalPercent'],
            'playerPercent' => $card['playerPercent'],
        ];
    }
}
