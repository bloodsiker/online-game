<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Application\Services\Combat\Boss\Mechanics;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossMechanic;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class BossMechanicControlTest extends TestCase
{
    /** @return iterable<string, array{class-string, bool}> */
    public static function mechanics(): iterable
    {
        foreach ([
            Mechanics\LifeDrainMechanic::class, Mechanics\AoeAttackMechanic::class, Mechanics\DebuffPlayerMechanic::class,
            Mechanics\SummonMinionsMechanic::class, Mechanics\TeleportMechanic::class, Mechanics\MirrorImageMechanic::class,
            Mechanics\BuffSelfMechanic::class, Mechanics\EnrageMechanic::class, Mechanics\BerserkMechanic::class,
            Mechanics\MassDebuffMechanic::class, Mechanics\DispelPlayersMechanic::class,
        ] as $class) {
            yield class_basename($class) => [$class, true];
        }
        foreach ([
            Mechanics\ShieldMechanic::class, Mechanics\ImmunityMechanic::class, Mechanics\ReflectDamageMechanic::class,
            Mechanics\DamageToHealMechanic::class, Mechanics\RegenerationMechanic::class, Mechanics\DeathExplosionMechanic::class,
            Mechanics\ReviveMechanic::class,
        ] as $class) {
            yield class_basename($class) => [$class, false];
        }
    }

    #[DataProvider('mechanics')]
    public function test_only_boss_actions_are_blocked_by_stun_or_paralysis(string $class, bool $requiresAction): void
    {
        $this->assertSame($requiresAction, app()->make($class, ['mechanic' => new BossMechanic(['config' => []])])->requiresAction());
    }
}
