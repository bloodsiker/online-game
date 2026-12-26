<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemUse;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Item\Application\DTOs\UseItemInputDTO;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Заблокированные строки и выбор игрока для одного использования предмета. */
final readonly class ItemUseContext
{
    public function __construct(
        public User $user,
        public Player $player,
        public Backpack $backpack,
        public UseItemInputDTO $input,
        /** Цель дебаффа (уже заблокированы), если игрок её указал. */
        public ?User $targetUser = null,
        public ?Player $targetPlayer = null,
    ) {}
}
