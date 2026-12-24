<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Modules\Item\Domain\Services\ItemRequirementService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Share\Domain\Enums\ShareItemRequirementType;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ItemRequirementBatchQueryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('skills', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('share_item_requirements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('share_item_id');
            $table->string('type');
            $table->string('stat_key')->nullable();
            $table->unsignedBigInteger('skill_id')->nullable();
            $table->unsignedInteger('min_value');
            $table->timestamps();
        });
        Schema::create('player_skills', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('player_id');
            $table->unsignedBigInteger('skill_id');
            $table->unsignedInteger('lvl');
            $table->timestamps();
        });
    }

    public function test_all_skill_requirements_are_checked_with_one_player_skills_query(): void
    {
        DB::table('share_items')->insert(['id' => 1, 'name' => 'Test item']);

        for ($skillId = 1; $skillId <= 5; $skillId++) {
            DB::table('skills')->insert(['id' => $skillId, 'name' => 'Skill '.$skillId]);
            DB::table('share_item_requirements')->insert([
                'share_item_id' => 1,
                'type' => ShareItemRequirementType::SKILL->value,
                'skill_id' => $skillId,
                'min_value' => 3,
            ]);
            DB::table('player_skills')->insert([
                'player_id' => 10,
                'skill_id' => $skillId,
                'lvl' => 3,
            ]);
        }

        $player = (new Player)->forceFill(['id' => 10]);
        $player->exists = true;

        DB::flushQueryLog();
        DB::enableQueryLog();

        $error = (new ItemRequirementService)->check($player, ShareItem::findOrFail(1));

        $playerSkillQueries = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(static fn (string $query): bool => str_starts_with(strtolower($query), 'select')
                && str_contains(strtolower($query), 'player_skills'));

        $this->assertNull($error);
        $this->assertCount(1, $playerSkillQueries);
    }

    public function test_bag_and_shop_tooltips_receive_the_endurance_used_to_check_equipment(): void
    {
        $this->withoutVite();
        DB::table('share_items')->insert(['id' => 1, 'name' => 'Нагрудник']);
        DB::table('share_item_requirements')->insert([
            'share_item_id' => 1,
            'type' => ShareItemRequirementType::STAT->value,
            'stat_key' => 'endurance',
            'min_value' => 19,
        ]);
        $player = (new Player)->forceFill(['lvl' => 10, 'endurance' => 19])->setRelation('skills', collect());
        $this->actingAs((new User)->forceFill(['id' => 1])->setRelation('player', $player));

        $item = ShareItem::findOrFail(1);
        $this->assertNull((new ItemRequirementService)->check($player, $item));
        foreach ([
            'backpack::bag' => ['page' => ['group' => 'main']],
            'backpack::equip' => ['page' => []],
            'shop::vue-page' => ['shopPage' => []],
        ] as $view => $data) {
            $this->assertStringContainsString('"endurance":19', view($view, $data)->render());
        }

        $player->endurance = 18.9;
        $this->assertNotNull((new ItemRequirementService)->check($player, $item));
        $this->assertStringContainsString('"endurance":18', view('shop::vue-page', ['shopPage' => []])->render());
    }
}
