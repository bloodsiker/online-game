<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\GodTreasury;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\GodTreasury\Application\UseCases\ChargeGodRune;
use App\Modules\Item\Domain\Exceptions\ItemUseBlockedException;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesGodTreasuryFixture;
use Tests\TestCase;

class ChargeGodRuneTest extends TestCase
{
    use CreatesGodTreasuryFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGodTreasury();
    }

    public function test_charging_spends_sparks_and_swaps_rune_for_charged_one(): void
    {
        $this->giveItem(50, 10);
        $rune = $this->giveItem(51, 2);

        $charged = app(ChargeGodRune::class)->execute($this->treasuryUser(), $this->slot($rune));

        $this->assertSame(52, (int) $charged->id);
        $this->assertSame(5, $this->backpackCount(50));
        $this->assertSame(1, $this->backpackCount(51));
        $this->assertSame(1, $this->backpackCount(52));
    }

    public function test_not_enough_sparks_changes_nothing(): void
    {
        $this->giveItem(50, 3);
        $rune = $this->giveItem(51);

        try {
            app(ChargeGodRune::class)->execute($this->treasuryUser(), $this->slot($rune));
            $this->fail('без Искр зарядка не проходит');
        } catch (ItemUseBlockedException $exception) {
            $this->assertSame('Недостаточно Искр: нужно 5, у вас 3.', $exception->getMessage());
        }

        $this->assertSame(3, $this->backpackCount(50));
        $this->assertSame(1, $this->backpackCount(51));
        $this->assertSame(0, $this->backpackCount(52));
    }

    public function test_item_outside_tier_table_is_rejected(): void
    {
        $this->giveItem(50, 10);
        DB::table('share_items')->insert(['id' => 70, 'name' => json_encode(['ru' => 'Чужая руна'])]);
        $other = $this->giveItem(70);

        $this->expectExceptionMessage('Предмет настроен неверно. Обратитесь к администрации.');

        app(ChargeGodRune::class)->execute($this->treasuryUser(), $this->slot($other));
    }

    private function slot(int $itemId): Backpack
    {
        return Backpack::query()->with('item')->where('item_id', $itemId)->firstOrFail();
    }
}
