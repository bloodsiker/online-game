<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\UseCases;

use App\Modules\Item\Application\Services\ItemService;
use App\Modules\Item\Domain\Exceptions\ChestUnavailableException;
use App\Modules\User\Infrastructure\Persistence\Models\User;

class OpenChest
{
    public function __construct(
        private readonly ItemService $itemService,
    ) {}

    /** @throws ChestUnavailableException */
    public function execute(User $user, int $itemId): int
    {
        return $this->itemService->openChestOrFail($user, $itemId);
    }
}
