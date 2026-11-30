<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\DTOs;

use App\Modules\Interface\Application\MapGrid\MapGrid;

/** Данные Vue-фрейма боковой карты (/on-map). */
final readonly class OnMapPageDTO
{
    /**
     * @param  ?array{id: int, name: string}  $liveMap  карта для настройки «скрывать игроков» (не задаётся в подземельях)
     * @param  array{clan_id: ?int, friends: list<int>, enemies: list<int>}  $relations
     */
    public function __construct(
        public ?MapGrid $grid,
        public bool $explicitSlug,
        public ?string $mapSlug,
        public ?array $liveMap,
        public bool $hideOtherPlayers,
        public array $relations,
    ) {}
}
