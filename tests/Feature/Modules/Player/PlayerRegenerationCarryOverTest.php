<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Player;

use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

final class PlayerRegenerationCarryOverTest extends TestCase
{
    private ?StatSheet $sheet = null;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('players', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('hp_now');
            $table->integer('hp_max');
            $table->integer('mp_now');
            $table->integer('mp_max');
            $table->timestamp('last_regen_at')->nullable();
            $table->integer('regen_hp_start')->nullable();
            $table->integer('regen_mp_start')->nullable();
            $table->timestamps();
        });

        $stats = Mockery::mock(PlayerStatService::class);
        $stats->shouldReceive('cachedSheet')->andReturnUsing(fn (): ?StatSheet => $this->sheet);
        $this->app->instance(PlayerStatService::class, $stats);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_mana_keeps_regenerating_when_hits_come_faster_than_the_regen_tick(): void
    {
        // Мана 420 → 1 MP/сек, HP 900 → 1 HP/сек. Удар каждые 2 сек — раньше каждый обнулял отсчёт.
        $this->sheet = $this->sheet(hpMax: 900, mpMax: 420);
        $player = $this->player(hp: 500, mp: 100);

        for ($second = 2; $second <= 20; $second += 2) {
            Carbon::setTestNow(Carbon::parse('2026-12-14 12:00:00')->addSeconds($second));
            $player->hp_now -= 3;
            $player->save();
        }

        $player->refresh();
        $this->assertSame(500 + 20 - 30, (int) $player->hp_now);
        $this->assertSame(120, (int) $player->mp_now);

        // Дальше тик сервера продолжает с того же места, без скачков и без потерь.
        Carbon::setTestNow(Carbon::parse('2026-12-14 12:00:25'));
        $player->regenerate(900, 420);
        $this->assertSame(495, (int) $player->hp_now);
        $this->assertSame(125, (int) $player->mp_now);
    }

    public function test_fractional_regen_is_not_lost_between_frequent_changes(): void
    {
        // 100 MP за 420 сек ≈ 0,24 MP/сек: при сбросе отсчёта на каждом ходе (2 сек) не восстанавливалось бы ничего.
        $this->sheet = $this->sheet(hpMax: 900, mpMax: 100);
        $player = $this->player(hp: 500, mp: 0);

        for ($second = 2; $second <= 42; $second += 2) {
            Carbon::setTestNow(Carbon::parse('2026-12-14 12:00:00')->addSeconds($second));
            $player->hp_now -= 1;
            $player->save();
        }

        $this->assertSame(10, (int) $player->fresh()->mp_now);
    }

    public function test_spending_mana_credits_pending_regen_and_never_exceeds_max(): void
    {
        $this->sheet = $this->sheet(hpMax: 900, mpMax: 420);
        $player = $this->player(hp: 900, mp: 415);

        Carbon::setTestNow(Carbon::parse('2026-12-14 12:00:30'));
        $player->mp_now -= 50;
        $player->save();

        // 415 + 5 (до максимума) − 50; HP уже полное и не растёт.
        $this->assertSame(370, (int) $player->fresh()->mp_now);
        $this->assertSame(900, (int) $player->fresh()->hp_now);
    }

    public function test_without_a_resolved_sheet_pending_regen_is_credited_and_the_count_restarts(): void
    {
        $this->sheet = null;
        $player = $this->player(hp: 500, mp: 100, hpMax: 900, mpMax: 420);

        Carbon::setTestNow(Carbon::parse('2026-12-14 12:00:10'));
        $player->mp_now += 30;
        $player->save();

        $player->refresh();
        $this->assertSame(140, (int) $player->mp_now);
        $this->assertSame('2026-12-14 12:00:10', $player->last_regen_at->toDateTimeString());
        $this->assertSame(140, (int) $player->regen_mp_start);
    }

    public function test_dead_player_gets_no_hp_from_pending_regen(): void
    {
        $this->sheet = $this->sheet(hpMax: 900, mpMax: 420);
        $player = $this->player(hp: 10, mp: 100);

        Carbon::setTestNow(Carbon::parse('2026-12-14 12:00:20'));
        $player->hp_now = 0;
        $player->save();

        $this->assertSame(0, (int) $player->fresh()->hp_now);
    }

    private function player(int $hp, int $mp, int $hpMax = 900, int $mpMax = 420): Player
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 12:00:00'));
        $id = DB::table('players')->insertGetId([
            'hp_now' => $hp,
            'hp_max' => $hpMax,
            'mp_now' => $mp,
            'mp_max' => $mpMax,
            'last_regen_at' => now(),
            'regen_hp_start' => $hp,
            'regen_mp_start' => $mp,
        ]);

        return Player::query()->withoutEagerLoads()->findOrFail($id);
    }

    private function sheet(int $hpMax, int $mpMax): StatSheet
    {
        $sheet = new StatSheet;
        $sheet->hpMax = $hpMax;
        $sheet->mpMax = $mpMax;

        return $sheet;
    }
}
