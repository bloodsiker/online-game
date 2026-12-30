<?php

declare(strict_types=1);

namespace App\Modules\Battle\Domain\Models;

use App\Modules\Battle\Domain\Enums\MonsterDropDelivery;

final readonly class MonsterDropRecord
{
    public function __construct(
        public ?int $userId,
        public ?int $monsterId,
        public ?string $monsterName,
        public bool $isBoss,
        public ?int $shareItemId,
        public ?string $itemName,
        public int $count,
        public MonsterDropDelivery $delivery,
        public ?float $dropChance = null,
        public ?int $battleId = null,
        public ?int $locationId = null,
        public ?int $mapId = null,
        public ?int $dungeonSessionId = null,
        public ?int $partyId = null,
        public ?int $clanId = null,
        public ?int $itemId = null,
    ) {}
}
