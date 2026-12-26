<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\Services;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Предметы для целей «доставить»: выдаются при взятии квеста и забираются при отмене. */
final class QuestDeliverItems
{
    public function __construct(
        private readonly BackpackService $backpack,
    ) {}

    /** Выдать предметы этапа (или всего квеста без этапов). */
    public function give(User $user, Quest $quest, ?int $stageId = null): void
    {
        $objectives = $quest->objectives->where('type', 'deliver');

        if ($stageId !== null) {
            $objectives = $objectives->where('stage_id', $stageId);
        }

        $objectives->loadMissing('shareItem');

        foreach ($objectives as $objective) {
            $shareItem = $objective->shareItem;
            if ($shareItem) {
                $this->backpack->addItemByShareItem($user, $shareItem, $objective->required_amount);
            }
        }
    }

    /** Забрать выданные предметы всех целей «доставить» (квест должен быть загружен с objectives.shareItem). */
    public function takeBack(User $user, Quest $quest): void
    {
        foreach ($quest->objectives->where('type', 'deliver') as $objective) {
            $shareItem = $objective->shareItem;
            if ($shareItem) {
                $this->backpack->removeItemByShareItem($user, $shareItem, $objective->required_amount);
            }
        }
    }
}
