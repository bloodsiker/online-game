<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Application\UseCases;

use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Structure\Blacksmith\Application\DTOs\BlacksmithActionResultDTO;
use App\Modules\Structure\Blacksmith\Domain\Contracts\BlacksmithInventoryRepository;
use App\Modules\Structure\Blacksmith\Domain\Contracts\TransactionManager;
use App\Modules\Structure\Blacksmith\Domain\Services\ElementInfusionService;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Вплавление камня стихии в не надетый предмет. Пользователь блокируется, чтобы двойной клик не списал золото дважды. */
class InfuseElement
{
    public function __construct(
        private readonly BlacksmithInventoryRepository $inventoryRepository,
        private readonly TransactionManager $transactionManager,
        private readonly ElementInfusionService $infusion,
    ) {}

    public function execute(User $user, int $itemId, int $stoneId): BlacksmithActionResultDTO
    {
        $result = $this->transactionManager->run(function () use ($user, $itemId, $stoneId): array {
            $locked = User::without('player')->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $itemSlot = $this->inventoryRepository->findOwnedSlotByTypes($locked, $itemId, [
                ShareItemType::WEAPON->value,
                ...ShareItemType::values(ShareItemType::elementResistTypes()),
            ]);
            if ($itemSlot === null || (int) $itemSlot->equipped !== 0) {
                return ['success' => false, 'message' => __('Предмет не найден. Снимите его, если он надет.')];
            }
            $stoneSlot = $this->inventoryRepository->findOwnedSlotByTypes($locked, $stoneId, [ShareItemType::ELEMENT_STONE->value]);
            if ($stoneSlot === null) {
                return ['success' => false, 'message' => __('Камень стихии не найден.')];
            }

            return $this->infusion->infuse($locked, $itemSlot, $stoneSlot);
        });

        return new BlacksmithActionResultDTO($result['success'], $result['message'], $result['success']);
    }
}
