<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GodTreasury;

use App\Modules\GodTreasury\Domain\Services\MechanismAssignment;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MechanismAssignmentTest extends TestCase
{
    public function test_every_slot_gets_a_distinct_key(): void
    {
        $result = (new MechanismAssignment)->assign([1, 2, 3, 4], [10, 20, 30, 40]);

        $this->assertSame([1, 2, 3, 4], array_keys($result));
        $this->assertEqualsCanonicalizing([10, 20, 30, 40], array_values($result));
    }

    public function test_assignment_varies_between_calls(): void
    {
        $seen = [];
        for ($i = 0; $i < 50; $i++) {
            $seen[json_encode((new MechanismAssignment)->assign([1, 2, 3, 4], [10, 20, 30, 40]))] = true;
        }

        $this->assertGreaterThan(1, count($seen));
    }

    public function test_counts_must_match(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new MechanismAssignment)->assign([1, 2, 3, 4], [10, 20, 30]);
    }
}
