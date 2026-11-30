<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\UseCases;

use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Автосдача клановых квестов: когда принявший выполнил все цели, награда выдаётся сразу,
 * без визита к НПС. Только простые квесты (без этапов, без сдачи предметов) — остальные сдаются вручную.
 */
class AutoCompleteClanQuest
{
    public function __construct(private readonly CompleteQuest $completeQuest) {}

    /** Возвращает название сданного квеста или null, если сдавать нечего. */
    public function execute(User $user): ?string
    {
        try {
            $progress = QuestClanProgress::query()
                ->where('user_id', $user->id)
                ->where('status', QuestPlayerStatus::IN_PROGRESS)
                ->with(['quest', 'objectives.questObjective'])
                ->first();

            if ($progress === null || $progress->quest->hasStages()) {
                return null;
            }

            $objectives = $progress->objectives;
            if ($objectives->isEmpty()
                || $objectives->contains(fn ($o): bool => $o->questObjective->type === 'deliver')
                || ! $progress->isAllObjectivesComplete()) {
                return null;
            }

            $this->completeQuest->execute($user, $progress->quest, (int) $progress->id, (int) $progress->revision);
        } catch (Throwable $e) {
            // Сбой автосдачи не должен ломать бой: квест остаётся сдаваемым у НПС.
            Log::warning('Clan quest auto-complete failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return null;
        }

        return (string) $progress->quest->getTranslation('title', app()->getLocale(), true);
    }
}
