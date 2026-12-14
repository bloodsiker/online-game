<?php

declare(strict_types=1);

namespace App\Modules\Dungeon\Application\UseCases;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Dungeon\Application\Services\DungeonRewardService;
use App\Modules\Dungeon\Domain\Contracts\DungeonRecordRepository;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\Dungeon;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonRecord;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonWeeklyReward;
use App\Modules\Post\Application\UseCases\SendSystemLetter;
use App\Modules\User\Application\Services\GameSettingsService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Призы за прошлую неделю рейтинга бесконечных данжей. Запускается планировщиком регулярно:
 * каждое место выдаётся один раз (отметка `rewarded_at` в рекорде), поэтому повторные запуски безопасны.
 */
final readonly class GrantDungeonWeeklyRewards
{
    public function __construct(
        private DungeonRecordRepository $recordRepository,
        private DungeonRewardService $rewardService,
        private BackpackService $backpackService,
        private ChatService $chatService,
        private SendSystemLetter $systemLetter,
        private GameSettingsService $gameSettings,
    ) {}

    /** Возвращает число выданных призов. */
    public function execute(CarbonInterface $now): int
    {
        $weekStart = $now->copy()->startOfWeek()->subWeek();
        $granted = 0;

        Dungeon::query()
            ->where('is_endless', true)
            ->whereHas('weeklyRewards')
            ->with('weeklyRewards.shareItem')
            ->get()
            ->each(function (Dungeon $dungeon) use ($weekStart, &$granted): void {
                foreach ($dungeon->weeklyRewards->groupBy(fn (DungeonWeeklyReward $reward): int => (int) $reward->is_group) as $isGroup => $rewards) {
                    $granted += $this->grantForBoard($dungeon, $weekStart, (bool) $isGroup, $rewards->keyBy('place')->all());
                }
            });

        return $granted;
    }

    /** @param array<int, DungeonWeeklyReward> $rewardsByPlace */
    private function grantForBoard(Dungeon $dungeon, CarbonInterface $weekStart, bool $isGroup, array $rewardsByPlace): int
    {
        $top = $this->recordRepository->weeklyTop((int) $dungeon->id, $weekStart, $isGroup, max(array_keys($rewardsByPlace)));
        $minWave = max(1, (int) $dungeon->weekly_reward_min_wave);
        $granted = 0;

        foreach ($top->values() as $index => $record) {
            $place = $index + 1;
            $reward = $rewardsByPlace[$place] ?? null;
            if ($reward === null || (int) $record->best_wave < $minWave || $record->rewarded_at !== null) {
                continue;
            }

            if ($this->grant($dungeon, $record, $reward, $place)) {
                $granted++;
            }
        }

        return $granted;
    }

    /** Копия уведомления о награде на почту — на языке игрока, обычным текстом (письма не рендерят разметку). */
    private function sendLetter(User $user, Dungeon $dungeon, DungeonWeeklyReward $reward, int $place, int $wave, bool $withItem): void
    {
        $locale = $this->gameSettings->get((int) $user->id)['language'] ?? 'ru';
        $locale = in_array($locale, ['ru', 'uk'], true) ? $locale : 'ru';
        $dungeonName = (string) $dungeon->getTranslation('name', $locale);
        $prize = __('post.dungeon_weekly_reward_diamond', ['diamond' => (int) $reward->diamond], $locale);
        if ($withItem) {
            $prize .= ' '.__('post.dungeon_weekly_reward_item', [
                'item' => (string) $reward->shareItem->getTranslation('name', $locale),
                'amount' => (int) $reward->amount,
            ], $locale);
        }

        $this->systemLetter->notify(
            (int) $user->id,
            __('post.dungeon_weekly_reward_subject', ['dungeon' => $dungeonName], $locale),
            __('post.dungeon_weekly_reward_text', ['dungeon' => $dungeonName, 'place' => $place, 'wave' => $wave, 'prize' => $prize], $locale),
        );
    }

    private function grant(Dungeon $dungeon, DungeonRecord $record, DungeonWeeklyReward $reward, int $place): bool
    {
        return DB::transaction(function () use ($dungeon, $record, $reward, $place): bool {
            $locked = DungeonRecord::query()->lockForUpdate()->find($record->id);
            $user = $locked !== null ? User::query()->lockForUpdate()->find($locked->user_id) : null;
            if ($locked === null || $locked->rewarded_at !== null || $user === null) {
                return false;
            }

            $this->rewardService->creditDiamonds($user, (int) $reward->diamond);
            $withItem = $reward->shareItem !== null && (int) $reward->amount > 0;
            if ($withItem) {
                $this->backpackService->addItemByShareItem($user, $reward->shareItem, (int) $reward->amount);
            }

            $locked->fill(['reward_place' => $place, 'rewarded_at' => now()])->save();

            $message = new LocalizedChatMessage($withItem ? 'chat.dungeon_weekly_reward' : 'chat.dungeon_weekly_reward_diamond', [
                'dungeon' => LocalizedChatMessage::contentName($dungeon),
                'place' => $place,
                'wave' => (int) $locked->best_wave,
                'diamond' => (int) $reward->diamond,
                'item_id' => (int) ($reward->share_item_id ?? 0),
                'amount' => (int) $reward->amount,
            ]);
            DB::afterCommit(fn () => $this->chatService->sendSystemToUser($user, $message));
            $this->sendLetter($user, $dungeon, $reward, $place, (int) $locked->best_wave, $withItem);

            return true;
        });
    }
}
