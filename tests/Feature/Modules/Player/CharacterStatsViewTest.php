<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Player;

use App\Modules\Player\Application\DTOs\AllocateStatsResultDTO;
use App\Modules\Player\Application\DTOs\CharacterDTO;
use App\Modules\Player\Application\UseCases\AllocateStats;
use App\Modules\Player\Application\UseCases\GetCharacter;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Tests\TestCase;

class CharacterStatsViewTest extends TestCase
{
    public function test_character_page_displays_all_resolved_combat_stats(): void
    {
        $this->withoutVite()->view('player::index', ['character' => $this->character(), 'group' => 'character'])
            ->assertSee('Сила крит. удара')
            ->assertSee('225%')
            ->assertSee('Шанс блока щитом')
            ->assertSee('27%')
            ->assertSee('Блок щитом (фикс.)')
            ->assertSee('Блок щитом')
            ->assertSee('18%')
            ->assertSee('Магическая атака')
            ->assertSee('Магическое сопротивление')
            ->assertSee('Магический крит')
            ->assertSee('16%');
    }

    public function test_saving_points_returns_the_resolved_character_snapshot(): void
    {
        $player = new Player;
        $user = (new User)->forceFill(['id' => 1])->setRelation('player', $player);
        $this->withoutMiddleware()->actingAs($user);
        $character = $this->character(baseStrength: 4);

        $this->mock(AllocateStats::class)
            ->shouldReceive('execute')->once()->with($player, ['strength' => 3])
            ->andReturn(new AllocateStatsResultDTO(freeStats: 0, strength: 4, intuition: 1, agility: 1, intelligence: 1, wisdom: 1, endurance: 1));
        $this->mock(GetCharacter::class)->shouldReceive('execute')->once()->with($player)->andReturn($character);

        $this->postJson(route('character.point_save'), ['strength' => 3])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('strength', 4)
            ->assertJsonPath('character_stats.allocation.free', 0)
            ->assertJsonPath('character_stats.allocation.bases.strength', 4)
            ->assertJsonPath('character_stats.hp.current', 90)
            ->assertJsonPath('character_stats.hp.max', 100)
            ->assertJsonPath('character_stats.mp.max', 80)
            ->assertJsonPath('character_stats.values.crit_damage.text', '225%');
    }

    private function character(int $baseStrength = 1): CharacterDTO
    {
        $stats = new StatSheet;
        $stats->hpMax = 100;
        $stats->mpMax = 80;
        $stats->critDamage = 225;
        $stats->blockChance = 27;
        $stats->blockFlat = 14;
        $stats->blockPercent = 18;
        $stats->magicAttack = 31;
        $stats->magicResistance = 42;
        $stats->magicCritical = 16;

        return new CharacterDTO(
            playerName: 'Тестовый герой',
            level: 10,
            raceName: 'Человек',
            hpNow: 90,
            mpNow: 70,
            money: 0,
            diamond: 0,
            bankBalance: 0,
            bankAccount: null,
            exp: 0,
            expUp: 100,
            expPercent: 0,
            victory: 0,
            death: 0,
            freeStats: 0,
            baseStrength: $baseStrength,
            baseIntuition: 1,
            baseAgility: 1,
            baseIntelligence: 1,
            baseWisdom: 1,
            baseEndurance: 1,
            stats: $stats,
            skills: [],
            weaponDamage: ['min' => 5, 'max' => 10],
        );

    }
}
