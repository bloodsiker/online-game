<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\DTOs;

final readonly class WhoUserDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public int $lvl,
        public string $time,
        public bool $isOnline,
        public ?string $clanName,
        public ?string $clanIcon,
        public ?int $clanId,
        public ?string $chatMuteTitle,
        public ?string $chatMuteExpiresAt,
        public bool $isDetained = false,
        public ?string $detentionReleaseAt = null,
        public ?string $injuryExpiresAt = null,
        public ?int $locationPresenceExpiresAt = null,
        public ?string $lastOnlineAt = null,
        public ?string $afkSince = null,
        public ?string $afkMessage = null,
    ) {}
}
