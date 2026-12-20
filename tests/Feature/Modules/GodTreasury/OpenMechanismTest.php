<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\GodTreasury;

use App\Modules\GodTreasury\Application\UseCases\OpenMechanism;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesGodTreasuryFixture;
use Tests\TestCase;

class OpenMechanismTest extends TestCase
{
    use CreatesGodTreasuryFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpGodTreasury();
    }

    public function test_no_mechanism_on_this_cell(): void
    {
        $this->startRun(locationId: 101);

        $this->assertSame('Здесь нет механизма.', $this->open());
    }

    public function test_already_opened_mechanism(): void
    {
        $this->startRun(openedSlots: [1], locationId: 102);

        $this->assertSame('Механизм уже открыт.', $this->open());
    }

    public function test_key_is_required(): void
    {
        $this->startRun(locationId: 102);

        $this->assertSame('Нужен ключ.', $this->open());
    }

    public function test_wrong_key_stays_in_hands(): void
    {
        $this->startRun(locationId: 102);
        $this->giveItem(62);

        $this->assertSame('Золотой ключ не подошёл к этой печати.', $this->open());
        $this->assertSame(1, $this->backpackCount(62));
        $this->assertNull(DB::table('god_treasury_run_mechanisms')->where('slot_id', 1)->value('opened_at'));
    }

    public function test_matching_key_opens_seal_and_is_consumed(): void
    {
        $this->startRun(locationId: 102);
        $this->giveItem(61);

        $this->assertSame('Печать открыта.', $this->open());
        $this->assertSame(0, $this->backpackCount(61));
        $this->assertNotNull(DB::table('god_treasury_run_mechanisms')->where('slot_id', 1)->value('opened_at'));
    }

    public function test_fourth_seal_opens_the_door(): void
    {
        $this->startRun(openedSlots: [1, 2, 3], locationId: 104);
        $this->giveItem(64);

        $this->assertSame('Все печати открыты. Дверь в зал открыта!', $this->open());
    }

    public function test_expired_key_phase(): void
    {
        $this->startRun(secondsLeft: -1, locationId: 102);
        $this->giveItem(61);

        $this->assertSame('Время поиска ключей истекло.', $this->open());
        $this->assertSame(1, $this->backpackCount(61));
    }

    public function test_hall_phase_does_not_open_seals(): void
    {
        $this->startRun(phase: 'hall', locationId: 102);
        $this->giveItem(61);

        $this->assertSame('Время поиска ключей истекло.', $this->open());
    }

    private function open(): string
    {
        return app(OpenMechanism::class)->execute($this->treasuryUser());
    }
}
