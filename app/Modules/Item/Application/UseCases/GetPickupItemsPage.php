<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\UseCases;

use App\Modules\GodTreasury\Application\Services\GodTreasuryKeyGuard;
use App\Modules\Item\Application\DTOs\PickupItemsPageDTO;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ItemModelTooltipStrategy;
use App\Modules\Item\Application\Mappers\PickupItemsPageViewMapper;
use App\Modules\Item\Application\Services\ItemService;
use App\Modules\Item\Domain\Contracts\ItemReadRepository;
use App\Modules\User\Infrastructure\Persistence\Models\User;

class GetPickupItemsPage
{
    public function __construct(
        private readonly ItemService $itemService,
        private readonly ItemReadRepository $readRepository,
        private readonly PickupItemsPageViewMapper $mapper,
        private readonly ItemTooltipCollector $tooltipCollector,
    ) {}

    public function execute(User $user, int $itemId): PickupItemsPageDTO
    {
        $message = $this->itemService->pickUpFromLocation($user, $itemId);
        $items = $this->readRepository->getLocationItems($user);
        $this->tooltipCollector->collectFrom(new ItemModelTooltipStrategy($items->pluck('item')));

        return $this->mapper->map(
            items: $items,
            message: $message,
            money: (int) $user->money,
            tooltips: $this->tooltipCollector->all(),
            // Отказ поднять второй ключ Сокровищницы — в модальном окне, а не строкой.
            messageModal: $message === GodTreasuryKeyGuard::message(),
        );
    }
}
