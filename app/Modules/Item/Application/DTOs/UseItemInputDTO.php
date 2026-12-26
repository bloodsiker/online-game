<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\DTOs;

/** Что игрок выбрал при использовании предмета (цель дебаффа, новое имя/раса/аватар, количество). */
final readonly class UseItemInputDTO
{
    public function __construct(
        public int $targetPlayerId = 0,
        public string $newName = '',
        public int $newRaceId = 0,
        public int $newAvatarId = 0,
        public int $quantity = 1,
    ) {}
}
