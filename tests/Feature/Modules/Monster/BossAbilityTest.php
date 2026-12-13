<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Monster;

use App\Modules\Battle\Application\Services\Combat\Boss\Mechanics\MassDebuffMechanic;
use App\Modules\Battle\Domain\Enums\BossMechanicType;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossAbility;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossMechanic;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionProperty;
use Tests\TestCase;

class BossAbilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('boss_abilities', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('mechanic_type');
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('icon')->nullable();
            $table->json('default_config')->nullable();
            $table->timestamps();
        });
        Schema::create('boss_mechanics', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('monster_id');
            $table->unsignedBigInteger('boss_ability_id')->nullable();
            $table->string('mechanic_type');
            $table->string('image')->nullable();
            $table->unsignedInteger('trigger_hp_percent')->nullable();
            $table->unsignedInteger('trigger_turn')->nullable();
            $table->json('config')->nullable();
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function test_boss_config_overrides_ability_preset_and_reaches_the_mechanic(): void
    {
        $ability = BossAbility::query()->create([
            'slug' => 'witch_silence_curse',
            'mechanic_type' => BossMechanicType::MASS_DEBUFF,
            'name' => ['ru' => 'Проклятие немоты', 'uk' => 'Прокляття німоти'],
            'default_config' => ['effect_type' => 'silence', 'duration' => 40, 'cooldown_turns' => 28],
        ]);
        $mechanic = BossMechanic::query()->create([
            'monster_id' => 1,
            'boss_ability_id' => $ability->id,
            'mechanic_type' => BossMechanicType::MASS_DEBUFF,
            'config' => ['duration' => 60],
        ]);

        $mechanic = $mechanic->fresh();
        $this->assertSame(['effect_type' => 'silence', 'duration' => 60, 'cooldown_turns' => 28], $mechanic->effectiveConfig());
        $this->assertSame('Проклятие немоты', $mechanic->getLabel());

        $instance = $mechanic->getInstance();
        $this->assertInstanceOf(MassDebuffMechanic::class, $instance);
        $this->assertSame(60, (new ReflectionProperty($instance, 'config'))->getValue($instance)['duration']);
    }

    public function test_mechanic_without_ability_keeps_type_label_icon_and_own_config(): void
    {
        $mechanic = BossMechanic::query()->create([
            'monster_id' => 1,
            'mechanic_type' => BossMechanicType::ENRAGE,
            'config' => ['damage_increase_percent' => 40],
        ])->fresh();

        $this->assertSame(['damage_increase_percent' => 40], $mechanic->effectiveConfig());
        $this->assertSame(BossMechanicType::ENRAGE->getLabel(), $mechanic->getLabel());
        $this->assertSame(BossMechanicType::ENRAGE->iconUrl(), $mechanic->iconUrl());
    }

    public function test_ability_icon_is_used_before_type_icon_and_mechanic_image_wins(): void
    {
        $ability = BossAbility::query()->create([
            'slug' => 'swamp_fog',
            'mechanic_type' => BossMechanicType::MASS_DEBUFF,
            'name' => ['ru' => 'Болотный туман'],
            'icon' => 'boss-abilities/fog.png',
        ]);
        $mechanic = BossMechanic::query()->create([
            'monster_id' => 1,
            'boss_ability_id' => $ability->id,
            'mechanic_type' => BossMechanicType::MASS_DEBUFF,
        ])->fresh();

        $this->assertStringEndsWith('boss-abilities/fog.png', $mechanic->iconUrl());

        $mechanic->image = 'boss-mechanics/own.png';
        $this->assertStringEndsWith('boss-mechanics/own.png', $mechanic->iconUrl());
    }
}
