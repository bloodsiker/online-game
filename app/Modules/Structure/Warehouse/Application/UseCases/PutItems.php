<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Application\UseCases;

use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Application\DTOs\WarehouseResultDTO;
use App\Modules\Structure\Warehouse\Domain\Contracts\TransactionManager;
use App\Modules\Structure\Warehouse\Domain\Contracts\WarehouseInventoryRepository;
use App\Modules\User\Infrastructure\Persistence\Models\User;

class PutItems
{
    public function __construct(
        private readonly WarehouseInventoryRepository $inventoryRepository,
        private readonly TransactionManager $transactionManager,
    ) {}

    /**
     * @param  array<int, array{selected: int, count: int}>  $checkedItems  keyed by item_id
     */
    public function execute(User $user, Structure $warehouse, array $checkedItems): WarehouseResultDTO
    {
        $putItems = array_filter($checkedItems, fn ($p) => isset($p['selected']) && $p['selected'] == 1);

        if (empty($putItems)) {
            return new WarehouseResultDTO(false, 'Не выбраны предметы для хранения.');
        }

        $countInWarehouse = $this->inventoryRepository->countWarehouseItems($user->id, $warehouse->id);
        $items = $this->inventoryRepository->getBackpackItemsForTransfer($user->id, array_map('intval', array_keys($putItems)));

        if ($items->isEmpty()) {
            return new WarehouseResultDTO(false, 'Эти предметы нельзя положить в хранилище.');
        }

        $toInsert = [];
        $toStack = [];
        $newStackIndexes = [];
        $duplicateStacks = [];
        $toSubtract = [];
        $toDeleteItemIds = [];
        $storedItems = [];
        $isLimit = false;
        $totalCost = 0;

        $stackableIds = $items->filter(fn ($item) => $item->item->itemInfo->is_stackable)
            ->pluck('item.share_item_id')->unique();
        foreach ($stackableIds as $shareItemId) {
            $stacks = $this->inventoryRepository->getWarehouseStacks($user->id, $warehouse->id, (int) $shareItemId);
            $target = $stacks->shift();
            if ($target !== null) {
                $toStack[$shareItemId] = ['warehouse' => $target, 'add' => $stacks->sum('count')];
            }
            if ($stacks->isNotEmpty()) {
                $duplicateStacks[$shareItemId] = $stacks;
                $countInWarehouse -= $stacks->count();
            }
        }

        foreach ($items as $item) {
            $shareItemId = (int) $item->item->share_item_id;
            $stackable = $item->item->itemInfo->is_stackable;
            $hasStack = isset($toStack[$shareItemId]);
            $newStackIndex = $stackable ? ($newStackIndexes[$shareItemId] ?? null) : null;

            if (! $hasStack && $newStackIndex === null && $countInWarehouse + count($toInsert) >= $user->warehouse_count) {
                $isLimit = true;

                continue;
            }

            $wantCount = (int) ($putItems[$item->item_id]['count'] ?? $item->count);
            $actualCount = min($wantCount, $item->count);
            $totalCost += 10;
            $storedItems[] = [
                'name' => $item->item->getNameWithTreasureTerritory(),
                'count' => $actualCount,
            ];

            if ($hasStack) {
                $toStack[$shareItemId]['add'] += $actualCount;
            } elseif ($newStackIndex !== null) {
                $toInsert[$newStackIndex]['count'] += $actualCount;
            } else {
                if ($stackable) {
                    $newStackIndexes[$shareItemId] = count($toInsert);
                }
                $toInsert[] = [
                    'user_id' => $user->id,
                    'structure_id' => $warehouse->id,
                    'item_id' => $item->item_id,
                    'count' => $actualCount,
                    // Часть стака остаётся в рюкзаке — в хранилище кладём копию предмета, а не тот же items.id.
                    'split' => $item->count > $actualCount,
                ];
            }

            if ($item->count <= $actualCount) {
                $toDeleteItemIds[] = $item->item_id;
            } else {
                $toSubtract[] = ['item' => $item, 'count' => $actualCount];
            }
        }

        if ($user->money < $totalCost) {
            return new WarehouseResultDTO(false, sprintf(
                'У вас не достаточно %s монет для хранения вещей',
                number_format($totalCost, 0, ',', ' '),
            ));
        }

        $this->transactionManager->run(function () use ($toStack, $duplicateStacks, $toInsert, $toSubtract, $toDeleteItemIds, $user, $totalCost): void {
            foreach ($toStack as $stack) {
                $stack['warehouse']->count += $stack['add'];
                $this->inventoryRepository->saveWarehouseItem($stack['warehouse']);
            }

            foreach ($duplicateStacks as $stacks) {
                foreach ($stacks as $duplicate) {
                    $this->inventoryRepository->deleteWarehouseItem($duplicate);
                }
            }

            if ($toInsert !== []) {
                $this->inventoryRepository->insertWarehouseItems(array_map(function (array $row): array {
                    if ($row['split']) {
                        $row['item_id'] = $this->inventoryRepository->duplicateItem((int) $row['item_id']);
                    }
                    unset($row['split']);

                    return $row;
                }, $toInsert));
            }

            foreach ($toSubtract as $sub) {
                $sub['item']->count -= $sub['count'];
                $this->inventoryRepository->saveBackpackItem($sub['item']);
            }

            if ($toDeleteItemIds !== []) {
                $this->inventoryRepository->deleteBackpackItems($user->id, $toDeleteItemIds);
            }

            $user->money -= $totalCost;
            $user->save();
        });

        if ($isLimit) {
            return new WarehouseResultDTO(false, 'У вас не достаточно свободных мест в хранилище.', $storedItems);
        }

        return new WarehouseResultDTO(true, '', $storedItems);
    }
}
