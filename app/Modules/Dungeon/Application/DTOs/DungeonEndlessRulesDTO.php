<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\DTOs;

/** Правила бесконечного данжа для страницы данжа — собираются из его настроек и наград этажей. */
final readonly class DungeonEndlessRulesDTO
{
    /**
     * @param  list<DungeonFloorRewardDTO>  $checkpointRewards  сундуки контрольных точек
     * @param  list<DungeonFloorRewardDTO>  $floorDrops  редкий дроп с любого этажа
     */
    public function __construct(
        public int $checkpointEvery,
        public int $bossEvery,
        public int $powerPerWavePercent,
        public int $weeklyRewardMinWave,
        public array $checkpointRewards,
        public array $floorDrops,
    ) {}
}
