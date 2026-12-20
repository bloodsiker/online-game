<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\DTOs;

/** Что показать в панели Сокровищницы богов на текущей клетке. */
final readonly class GodTreasuryPanelDTO
{
    /**
     * @param  list<array{name: string, opened: bool, here: bool}>  $mechanisms
     * @param  array{name: string, opened: bool}|null  $sealHere  печать на этой клетке
     */
    public function __construct(
        public string $phase,
        public int $endsAt,
        public ?string $heldKeyName,
        public array $mechanisms,
        public ?array $sealHere,
        public bool $onDoor,
        public bool $doorOpen,
        public int $chestsLeft,
        public int $chestsTotal,
        public int $chestsHere,
        public string $mechanismUrl,
        public string $hallUrl,
        public string $exitUrl,
        public string $locationUrl,
        public string $lootUrl,
    ) {}

    public function isKeys(): bool
    {
        return $this->phase === 'keys';
    }

    /** Состояние для Vue-панели (адреса и подписи передаются отдельно, в GodTreasuryPanelProps). */
    public function toArray(): array
    {
        return [
            'phase' => $this->phase,
            'endsAt' => $this->endsAt,
            'heldKeyName' => $this->heldKeyName,
            'mechanisms' => $this->mechanisms,
            'sealHere' => $this->sealHere,
            'onDoor' => $this->onDoor,
            'doorOpen' => $this->doorOpen,
            'chestsLeft' => $this->chestsLeft,
            'chestsTotal' => $this->chestsTotal,
            'chestsHere' => $this->chestsHere,
        ];
    }
}
