<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Application\UseCases;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Structure\Blacksmith\Application\DTOs\BlacksmithActionResultDTO;
use App\Modules\Structure\Blacksmith\Application\DTOs\BreakItemDTO;
use App\Modules\Structure\Blacksmith\Domain\Contracts\BlacksmithInventoryRepository;
use App\Modules\Structure\Blacksmith\Domain\Contracts\BlacksmithReadRepository;
use App\Modules\Structure\Blacksmith\Domain\Contracts\TransactionManager;
use App\Modules\Structure\Blacksmith\Domain\Services\BreakService;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;

class BreakItem
{
    public function __construct(
        private readonly BlacksmithReadRepository $readRepository,
        private readonly BlacksmithInventoryRepository $inventoryRepository,
        private readonly TransactionManager $transactionManager,
        private readonly BreakService $breakService,
    ) {}

    public function execute(BreakItemDTO $data): BlacksmithActionResultDTO
    {
        return $this->transactionManager->run(function () use ($data) {
            $user = User::without('player')->whereKey($data->user->id)->lockForUpdate()->firstOrFail();
            $structure = $this->readRepository->findStructureOrFail($data->blacksmithId);
            abort_unless($structure->type === Structure::TYPE_BLACKSMITH && $structure->is_active
                && (int) $structure->location_id === (int) $user->location_id, 403);

            $item = $this->inventoryRepository->findOwnedSlotsForUpdate($user, [$data->itemId])->first();
            if ($item === null) {
                return new BlacksmithActionResultDTO(false, 'Не найден предмет для кристализации');
            }

            $salvageResult = $this->breakService->salvage($item->item->itemInfo);
            if (! $salvageResult->success) {
                return BlacksmithActionResultDTO::fromSalvageResult($salvageResult);
            }

            $crystal = $this->readRepository->findCrystalOrFail();
            $hasBackpack = $this->inventoryRepository->findOwnedSlotByShareItemIdForUpdate($user, $crystal->id);
            if ($item->count > 1) {
                $item->decrement('count');
            } else {
                $item->delete();
                $item->item->delete();
            }

            $countCrystal = $salvageResult->crystalCount;

            if ($hasBackpack !== null && $crystal->is_stackable) {
                $hasBackpack->increment('count', $countCrystal);
            } else {
                $newItem = new Item;
                $newItem->share_item_id = $crystal->id;
                $newItem->save();

                Backpack::createForItem(userId: (int) $user->id, item: $newItem, count: $countCrystal);
            }

            return BlacksmithActionResultDTO::fromSalvageResult($salvageResult);
        });
    }
}
