<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Location;

use App\Modules\Location\Application\Services\GatheringNodePlacement;
use PHPUnit\Framework\TestCase;

final class GatheringNodePlacementTest extends TestCase
{
    public function test_new_nodes_never_overlap_any_node_of_the_map(): void
    {
        $placement = new GatheringNodePlacement;
        // Плотная карта, как на проде: 23 точки в границах 8–92%.
        for ($run = 0; $run < 50; $run++) {
            $occupied = [];
            for ($i = 0; $i < 23; $i++) {
                $position = $placement->pick(8, 92, 8, 92, $occupied);
                $this->assertGreaterThanOrEqual(
                    GatheringNodePlacement::MIN_GAP_PX,
                    $placement->nearestGapPx($position[0], $position[1], $occupied),
                    'Иконка ресурса легла на другую.',
                );
                $occupied[] = $position;
            }
        }
    }

    public function test_respawned_node_moves_away_from_its_previous_place_without_overlapping(): void
    {
        $placement = new GatheringNodePlacement;
        $occupied = [[20.0, 20.0], [50.0, 50.0], [80.0, 80.0]];
        for ($run = 0; $run < 200; $run++) {
            [$x, $y] = $placement->pick(8, 92, 8, 92, $occupied, previous: [50.0, 50.0]);
            $this->assertGreaterThanOrEqual(18, hypot($x - 50.0, $y - 50.0));
            $this->assertGreaterThanOrEqual(GatheringNodePlacement::MIN_GAP_PX, $placement->nearestGapPx($x, $y, $occupied));
        }
    }

    public function test_full_area_falls_back_to_the_freest_place_inside_bounds(): void
    {
        $placement = new GatheringNodePlacement;
        // Крошечная зона, уже занятая по центру: идеального места нет, но точка остаётся в границах.
        [$x, $y] = $placement->pick(50, 52, 50, 52, [[51.0, 51.0]]);
        $this->assertTrue($x >= 50 && $x <= 52 && $y >= 50 && $y <= 52);
    }

    public function test_gap_uses_canvas_pixels_not_raw_percent(): void
    {
        $placement = new GatheringNodePlacement;
        // 3% по высоте холста 1254px ≈ 37.6px — уже не наложение; 3% по ширине 400px = 12px — наложение.
        $this->assertGreaterThan(36, $placement->nearestGapPx(50, 53, [[50, 50]]));
        $this->assertLessThan(36, $placement->nearestGapPx(53, 50, [[50, 50]]));
    }
}
