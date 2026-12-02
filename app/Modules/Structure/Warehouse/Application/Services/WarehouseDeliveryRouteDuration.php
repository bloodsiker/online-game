<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Application\Services;

use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Infrastructure\Persistence\Models\WarehouseDeliveryRoute;
use Illuminate\Support\Facades\Cache;

final class WarehouseDeliveryRouteDuration
{
    public const DEFAULT_SECONDS = 600;

    private const MAX_SECONDS = 3600;

    private const CACHE_KEY = 'warehouse_delivery_location_graph_v1';

    public function forStructures(Structure $source, Structure $target): int
    {
        $configuredMinutes = WarehouseDeliveryRoute::minutesBetween($source, $target);
        if ($configuredMinutes !== null) {
            return min(self::MAX_SECONDS, max(self::DEFAULT_SECONDS, (int) $configuredMinutes * 60));
        }

        $from = (int) $source->location_id;
        $to = (int) $target->location_id;
        if ($from < 1 || $to < 1) {
            return self::DEFAULT_SECONDS;
        }

        $graph = Cache::remember(self::CACHE_KEY, now()->addMinutes(5), static function (): array {
            return Location::query()->get(['id', 'north', 'south', 'east', 'west', 'up', 'down'])
                ->mapWithKeys(static fn (Location $location): array => [
                    (int) $location->id => array_values(array_filter(array_map('intval', [
                        $location->north, $location->south, $location->east,
                        $location->west, $location->up, $location->down,
                    ]))),
                ])->all();
        });

        $distance = $this->distance($graph, $from, $to);
        if ($distance === null) {
            return self::DEFAULT_SECONDS;
        }

        // Десять переходов пути добавляют одну минуту к базовым десяти минутам.
        return min(self::MAX_SECONDS, self::DEFAULT_SECONDS + intdiv($distance, 10) * 60);
    }

    private function distance(array $graph, int $from, int $to): ?int
    {
        if (! array_key_exists($from, $graph) || ! array_key_exists($to, $graph)) {
            return null;
        }
        if ($from === $to) {
            return 0;
        }

        $queue = new \SplQueue;
        $queue->enqueue($from);
        $distances = [$from => 0];
        while (! $queue->isEmpty()) {
            $current = $queue->dequeue();
            foreach ($graph[$current] as $next) {
                if (isset($distances[$next])) {
                    continue;
                }
                $distances[$next] = $distances[$current] + 1;
                if ($next === $to) {
                    return $distances[$next];
                }
                if (isset($graph[$next])) {
                    $queue->enqueue($next);
                }
            }
        }

        return null;
    }
}
