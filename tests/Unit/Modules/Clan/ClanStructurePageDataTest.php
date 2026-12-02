<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Clan;

use App\Modules\Clan\Presentation\ViewData\ClanStructurePageData;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

final class ClanStructurePageDataTest extends TestCase
{
    public function test_treasury_exposes_permissions_and_paginated_logs_as_data(): void
    {
        $page = (new ClanStructurePageData)->make('clan::treasury.index', [
            'clanWarehouse' => (object) ['id' => 7],
            'clan' => (object) ['name' => '<Клан>', 'treasury' => 1200, 'tax_paid_until' => null],
            'membership' => (object) ['user' => (object) ['money' => 40, 'diamond' => 2]],
            'canWithdraw' => false, 'canPayTax' => true, 'isLeader' => false, 'taxPaid' => false, 'taxAmount' => 1000000,
            'logs' => new LengthAwarePaginator([(object) ['id' => 9, 'created_at' => now(), 'user' => (object) ['name' => 'Игрок'], 'amount' => 100, 'balance_after' => 1200, 'action' => 'deposit']], 100, 30, 2, ['path' => route('clan.treasury', 7)]),
        ], []);
        $this->assertArrayNotHasKey('html', $page);
        $this->assertSame('<Клан>', $page['clanName']);
        $this->assertFalse($page['canWithdraw']);
        $this->assertFalse($page['taxPaid']);
        $this->assertTrue($page['canPayTax']);
        $this->assertSame('deposit', $page['logs'][0]['action']);
        $this->assertSame([1, 2, 3, 4], array_column($page['pagination']['pages'], 'number'));
        $this->assertTrue($page['pagination']['pages'][1]['active']);
    }

    public function test_skill_requires_all_materials_and_preserves_expected_level(): void
    {
        $next = (object) [
            'level' => 1, 'required_clan_level' => 1, 'required_bonus_points' => 20, 'required_money' => 50,
            'magicSkill' => null, 'itemRequirements' => collect([(object) ['share_item_id' => 5, 'count' => 3, 'shareItem' => (object) ['name' => 'Камень', 'image' => '/item.gif']]]),
        ];
        $definition = (object) ['id' => 3, 'name' => 'Защита', 'description' => 'Бонус', 'max_level' => 5, 'icon' => '/skill.gif', 'levels' => collect([$next])];
        $data = [
            'hall' => (object) ['id' => 16, 'name' => 'Зал'], 'clan' => (object) ['name' => 'Клан', 'lvl' => 2, 'points' => 50],
            'user' => (object) ['money' => 100], 'canLearn' => true, 'definitions' => collect([$definition]),
            'learnedMap' => collect(), 'backpackShareItemCounts' => collect([5 => 2]),
        ];
        $presenter = new ClanStructurePageData;
        $first = $presenter->make('clan_skill_hall::index', $data, []);
        $this->assertFalse($first['skills'][0]['canLearn']);
        $this->assertSame(0, $first['skills'][0]['level']);
        $this->assertSame(2, $first['skills'][0]['items'][0]['have']);
        $data['backpackShareItemCounts'] = collect([5 => 3]);
        $second = $presenter->make('clan_skill_hall::index', $data, []);
        $this->assertTrue($second['skills'][0]['canLearn']);
        $this->assertStringEndsWith('/clan-skill-hall/16/learn/3', $second['skills'][0]['learnUrl']);
    }

    public function test_unconfigured_lair_retains_unavailable_state_and_empty_lists(): void
    {
        $page = (new ClanStructurePageData)->make('clan_boss::index', [
            'structure' => (object) ['id' => 37, 'name' => 'Логово', 'image' => null],
            'dungeon' => null, 'run' => null, 'clan' => null, 'currentState' => null, 'bossMonster' => null,
            'myContribution' => null, 'myRunContribution' => null, 'rating' => [], 'rewardReceipts' => collect(),
            'hitsLeft' => null, 'personalAvailableAt' => null, 'stages' => collect(), 'stageStates' => collect(),
            'canOpen' => false, 'canLeadOpen' => false, 'canAttack' => false, 'meetsLevel' => false, 'onLocation' => false,
        ], []);
        $this->assertSame('boss', $page['kind']);
        $this->assertNull($page['dungeon']);
        $this->assertFalse($page['hasClan']);
        $this->assertSame([], $page['receipts']);
        $this->assertSame([], $page['rating']);
        $this->assertSame([], $page['stages']);
    }
}
