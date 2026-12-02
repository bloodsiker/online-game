<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Application\Services;

use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

final class WarehouseMutex
{
    public function run(User $user, array $structureIds, ?int $clanId, Closure $callback): mixed
    {
        return DB::transaction(function () use ($user, $structureIds, $clanId, $callback) {
            $locked = User::query()->without('player')->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->setRawAttributes($locked->getAttributes(), true);
            $user->unsetRelation('clanMembership');
            if ($clanId !== null) {
                $clan = Clan::query()->whereKey($clanId)->lockForUpdate()->firstOrFail();
                if ($user->clanMembership?->clan_id == $clanId) {
                    $user->clanMembership->setRelation('clan', $clan);
                }
            }
            Structure::query()->whereIn('id', array_unique($structureIds))->orderBy('id')->lockForUpdate()->get();

            return $callback();
        }, 3);
    }
}
