<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Services;

use App\Modules\Location\Infrastructure\Persistence\Models\GatheringNode;
use App\Modules\Location\Infrastructure\Persistence\Models\MapGatheringResource;

/**
 * Место для точки сбора: в границах ресурса и так, чтобы иконка не накрыла ни одну другую точку карты
 * (все ресурсы карты рисуются на одном холсте). Координаты — проценты холста.
 */
final class GatheringNodePlacement
{
    /** Иконка 25px + значок добытчиков, выступающий на 7px, + зазор. */
    public const MIN_GAP_PX = 36;

    /** Узкое игровое окно: на широком экране по горизонтали иконки окажутся ещё дальше друг от друга. */
    public const REFERENCE_WIDTH_PX = 400;

    /** Высота холста .gathering-canvas (gathering.blade.php). */
    public const CANVAS_HEIGHT_PX = 1254;

    /** Новое место должно уйти от прежнего хотя бы на столько процентов — ресурс «переезжает». */
    private const MIN_MOVE_PERCENT = 18;

    private const ATTEMPTS = 60;

    /**
     * @param  GatheringNode|null  $node  Точка, которой ищем новое место (её прежние координаты не мешают и задают «переезд»).
     * @return array{0: float, 1: float}
     */
    public function choose(MapGatheringResource $config, ?GatheringNode $node = null): array
    {
        $occupied = GatheringNode::query()
            ->whereHas('mapResource', fn ($query) => $query->where('map_id', $config->map_id))
            ->when($node !== null, fn ($query) => $query->whereKeyNot($node->id))
            ->get(['x_percent', 'y_percent'])
            ->map(fn (GatheringNode $other): array => [(float) $other->x_percent, (float) $other->y_percent])
            ->all();

        return $this->pick(
            minX: (int) $config->min_x,
            maxX: (int) $config->max_x,
            minY: (int) $config->min_y,
            maxY: (int) $config->max_y,
            occupied: $occupied,
            previous: $node !== null ? [(float) $node->x_percent, (float) $node->y_percent] : null,
        );
    }

    /**
     * Первое случайное место без наложений (и вдали от прежнего); если такого нет — самое свободное из попыток.
     *
     * @param  list<array{0: float, 1: float}>  $occupied
     * @param  array{0: float, 1: float}|null  $previous
     * @return array{0: float, 1: float}
     */
    public function pick(int $minX, int $maxX, int $minY, int $maxY, array $occupied, ?array $previous = null): array
    {
        $best = null;
        $bestRank = null;

        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $x = random_int($minX * 100, $maxX * 100) / 100;
            $y = random_int($minY * 100, $maxY * 100) / 100;

            $gap = $this->nearestGapPx($x, $y, $occupied);
            $free = $gap >= self::MIN_GAP_PX;
            $moved = $previous === null || hypot($x - $previous[0], $y - $previous[1]) >= self::MIN_MOVE_PERCENT;

            if ($free && $moved) {
                return [$x, $y];
            }

            // Запасной выбор по приоритету: без наложения → ушёл от прежнего места → дальше от соседей.
            $rank = [(int) $free, (int) $moved, min($gap, 1.0e6)];
            if ($bestRank === null || $rank > $bestRank) {
                $best = [$x, $y];
                $bestRank = $rank;
            }
        }

        return $best;
    }

    /** @param  list<array{0: float, 1: float}>  $occupied */
    public function nearestGapPx(float $x, float $y, array $occupied): float
    {
        $nearest = INF;
        foreach ($occupied as [$otherX, $otherY]) {
            $nearest = min($nearest, hypot(
                ($x - $otherX) * self::REFERENCE_WIDTH_PX / 100,
                ($y - $otherY) * self::CANVAS_HEIGHT_PX / 100,
            ));
        }

        return $nearest;
    }
}
