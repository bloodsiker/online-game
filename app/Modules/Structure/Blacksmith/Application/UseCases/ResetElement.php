<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Application\UseCases;

use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Structure\Blacksmith\Application\DTOs\BlacksmithActionResultDTO;
use App\Modules\Structure\Blacksmith\Domain\Contracts\BlacksmithInventoryRepository;
use App\Modules\Structure\Blacksmith\Domain\Contracts\TransactionManager;
use App\Modules\Structure\Blacksmith\Domain\Services\ElementInfusionService;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Сброс стихии не надетого предмета за золото; камни не возвращаются. */
class ResetElement
{
    public function __construct(
        private readonly BlacksmithInventoryRepository $inventoryRepository,
        private readonly TransactionManager $transactionManager,
        private readonly ElementInfusionService $infusion,
    ) {}

    public function execute(User $user, int $itemId): BlacksmithActionResultDTO
    {
        $result = $this->transactionManager->run(function () use ($user, $itemId): array {
            $locked = User::without('player')->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $itemSlot = $this->inventoryRepository->findOwnedSlotByTypes($locked, $itemId, [
                ShareItemType::WEAPON->value,
                ...ShareItemType::values(ShareItemType::elementResistTypes()),
            ]);
            if ($itemSlot === null || (int) $itemSlot->equipped !== 0) {
                return ['success' => false, 'message' => __('Предмет не найден. Снимите его, если он надет.')];
            }

            return $this->infusion->reset($locked, $itemSlot->item);
        });

        return new BlacksmithActionResultDTO($result['success'], $result['message'], $result['success']);
    }
}
