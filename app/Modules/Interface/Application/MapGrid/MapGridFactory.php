<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\MapGrid;

use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Сетка карты по папке из таблицы maps: подземелья строятся из БД, остальные — из resources/data/maps. */
final class MapGridFactory
{
    public const DUNGEON_FOLDER = 'dungeon';

    public function __construct(
        private readonly StaticMapGridFactory $staticMaps,
        private readonly DungeonMapGridFactory $dungeons,
    ) {}

    public function supports(string $folder): bool
    {
        return $folder === self::DUNGEON_FOLDER || $this->staticMaps->supports($folder);
    }

    public function forFolder(string $folder, ?User $user): ?MapGrid
    {
        return match (true) {
            $folder === self::DUNGEON_FOLDER => $this->dungeons->make($user),
            $this->staticMaps->supports($folder) => $this->staticMaps->make($folder),
            default => null,
        };
    }
}
