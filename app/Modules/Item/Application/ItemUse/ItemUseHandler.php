<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemUse;

use App\Modules\Item\Application\DTOs\UseItemResultDTO;
use App\Modules\Item\Domain\Exceptions\ItemUseRejectedException;

/**
 * Один сценарий использования предмета из рюкзака (проход через врата, телепорт, эффекты…).
 * UseBackpackItem отдаёт предмет первому обработчику, который его поддерживает.
 */
interface ItemUseHandler
{
    public function supports(ItemUseContext $context): bool;

    /** @throws ItemUseRejectedException */
    public function handle(ItemUseContext $context): UseItemResultDTO;
}
