<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\UseCases;

use App\Modules\Item\Application\DTOs\ItemActionResultDTO;
use App\Modules\Item\Application\Services\ItemEquipService;
use App\Modules\Item\Domain\Contracts\ItemReadRepository;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\User\Infrastructure\Persistence\Models\User;

class EquipItem
{
    public function __construct(
        private readonly ItemEquipService $itemService,
        private readonly ItemReadRepository $readRepository,
        private readonly PlayerStatService $statService,
    ) {}

    public function execute(User $user, int $itemId): ItemActionResultDTO
    {
        $player = $user->player;
        $oldSheet = $this->statService->resolve($player);

        $error = $this->itemService->equip($user, $itemId);
        $item = $this->readRepository->findItem($itemId);

        if ($error === null) {
            $player->refresh();
            $this->statService->invalidate($player);
            $newSheet = $this->statService->resolve($player);
            $this->statService->scaleHp($player, $oldSheet->getHpMax(), $newSheet->getHpMax(), $oldSheet->getMpMax(), $newSheet->getMpMax());
        }

        return new ItemActionResultDTO(
            ok: $error === null,
            message: $error ?? '',
            hotbarRefresh: $item?->itemInfo?->slot?->value === 'belt',
        );
    }
}
