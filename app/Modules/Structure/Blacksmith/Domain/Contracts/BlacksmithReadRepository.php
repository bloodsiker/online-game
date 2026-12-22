<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Domain\Contracts;

use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;

interface BlacksmithReadRepository
{
    public function findStructureOrFail(int $id): Structure;

    public function findCrystalOrFail(): ShareItem;

    /** @return Collection<int, mixed> */
    public function getCraftRecipes(User $user): Collection;

    /** @return array<int, array{id:int, count:int}> */
    public function getResourceCounts(User $user): array;

    /** @return Collection<int, mixed> */
    public function getBreakableItems(User $user): Collection;

    /** @return Collection<int, mixed> */
    public function getUpgradeableItems(User $user): Collection;

    /** @return Collection<int, mixed> */
    public function getOwnedItemsByName(User $user, string $name): Collection;

    /** @return Collection<int, mixed> */
    public function getBaseScrolls(User $user): Collection;

    /** @return Collection<int, mixed> */
    public function getBonusScrolls(User $user): Collection;

    /** @return Collection<int, mixed> */
    public function getSocketableItems(User $user): Collection;

    /** @return Collection<int, mixed> */
    public function getGems(User $user): Collection;

    /** @return Collection<int, mixed> */
    public function getMounts(User $user): Collection;

    /** @return Collection<int, mixed> */
    public function getImbueableItems(User $user): Collection;

    /** @return Collection<int, mixed> */
    public function getRunes(User $user): Collection;

    /** @return Collection<int, mixed> */
    public function getRuneKeys(User $user): Collection;

    /** Не надетые оружие, части доспеха и щиты, в которые можно вплавить стихию. */
    public function getElementItems(User $user): Collection;

    /** Камни стихий в рюкзаке. */
    public function getElementStones(User $user): Collection;
}
