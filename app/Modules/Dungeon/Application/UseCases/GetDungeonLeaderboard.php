<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\UseCases;

use App\Modules\Dungeon\Application\DTOs\DungeonLeaderboardDTO;
use App\Modules\Dungeon\Application\DTOs\DungeonLeaderboardRowDTO;
use App\Modules\Dungeon\Application\DTOs\DungeonWeeklyPrizeDTO;
use App\Modules\Dungeon\Domain\Contracts\DungeonRecordRepository;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonRecord;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonWeeklyReward;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final readonly class GetDungeonLeaderboard
{
    private const TOP_LIMIT = 10;

    private const LAST_WEEK_LIMIT = 3;

    public function __construct(private DungeonRecordRepository $recordRepository) {}

    public function execute(Dungeon $dungeon, int $userId, CarbonInterface $now): ?DungeonLeaderboardDTO
    {
        if (! $dungeon->isEndless()) {
            return null;
        }

        $dungeonId = (int) $dungeon->id;
        $week = $now->copy()->startOfWeek();
        $lastWeek = $week->copy()->subWeek();
        $rewards = $dungeon->weeklyRewards()->with('shareItem')->where('is_group', false)->get();
        $prizeItems = $rewards->filter(fn (DungeonWeeklyReward $reward): bool => $reward->shareItem !== null && (int) $reward->amount > 0)
            ->map(fn (DungeonWeeklyReward $reward) => $reward->shareItem)
            ->unique('id')
            ->values();

        return new DungeonLeaderboardDTO(
            myWeeklyBest: $this->recordRepository->weeklyBest($dungeonId, $userId, $week, false),
            myAllTimeBest: $this->recordRepository->allTimeBest($dungeonId, $userId, false),
            myPlace: $this->recordRepository->weeklyPlace($dungeonId, $userId, $week, false),
            weekTop: $this->rows($this->recordRepository->weeklyTop($dungeonId, $week, false, self::TOP_LIMIT), $userId),
            lastWeekTop: $this->rows($this->recordRepository->weeklyTop($dungeonId, $lastWeek, false, self::LAST_WEEK_LIMIT), $userId),
            prizes: $rewards->map(fn (DungeonWeeklyReward $reward): DungeonWeeklyPrizeDTO => $this->prize($reward))->values()->all(),
            prizeMinWave: max(1, (int) $dungeon->weekly_reward_min_wave),
            weekEndsAt: $week->copy()->addWeek()->format('d.m H:i'),
            itemTooltipScript: $prizeItems->isEmpty()
                ? ''
                : app(ItemTooltipCollector::class)->collectFrom(new ShareItemTooltipStrategy($prizeItems))->renderScript(),
        );
    }

    private function prize(DungeonWeeklyReward $reward): DungeonWeeklyPrizeDTO
    {
        $item = (int) $reward->amount > 0 ? $reward->shareItem : null;

        return new DungeonWeeklyPrizeDTO(
            place: (int) $reward->place,
            diamond: (int) $reward->diamond,
            itemId: $item?->id,
            itemName: $item !== null ? (string) $item->name : null,
            itemImage: $item?->image ? asset($item->image) : null,
            itemColor: $item?->rarity?->color() ?? '',
            amount: (int) $reward->amount,
        );
    }

    /**
     * @param  Collection<int, DungeonRecord>  $records
     * @return list<DungeonLeaderboardRowDTO>
     */
    private function rows(Collection $records, int $userId): array
    {
        return $records->values()->map(fn (DungeonRecord $record, int $index): DungeonLeaderboardRowDTO => new DungeonLeaderboardRowDTO(
            place: $index + 1,
            userId: (int) $record->user_id,
            userName: (string) ($record->user?->name ?? '—'),
            wave: (int) $record->best_wave,
            achievedAt: $record->achieved_at?->format('d.m H:i') ?? '',
            isMe: (int) $record->user_id === $userId,
        ))->all();
    }
}
