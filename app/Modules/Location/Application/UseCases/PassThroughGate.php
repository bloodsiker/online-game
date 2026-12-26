<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\UseCases;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Battle\Infrastructure\Persistence\BattleRepository;
use App\Modules\Dungeon\Application\UseCases\ExpireDungeonSession;
use App\Modules\Influence\Application\Services\MapInfluenceRequirementService;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationGate;
use App\Modules\Structure\Prison\Application\Services\DetentionService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

class PassThroughGate
{
    public function __construct(
        private readonly BackpackService $backpackService,
        private readonly BattleRepository $battles,
        private readonly MapInfluenceRequirementService $influenceRequirements,
        private readonly ExpireDungeonSession $expireDungeonSession,
        private readonly DetentionService $detentionService,
    ) {}

    public function execute(User $user, int $gateId): void
    {
        if ($detentionMessage = $this->detentionService->blockLeaving($user)) {
            session()->flash('message', $detentionMessage);
        }

        $expired = $detentionMessage === null && $this->expireDungeonSession->execute($user);
        if ($expired) {
            session()->flash('message', 'Время этажа истекло! Вы выброшены из данжа.');
        }

        if (! $expired && $detentionMessage === null) {
            $this->move($user, $gateId);
        }
    }

    private function move(User $user, int $gateId): void
    {
        DB::transaction(function () use ($user, $gateId): void {
            $current = User::without('player')->lockForUpdate()->findOrFail($user->id);
            $gate = LocationGate::find($gateId);

            if ($gate === null || $gate->mode !== 'presence_pass' || $gate->from_location_id !== $current->location_id
                || $this->battles->hasLivingPlayerInActiveBattle($current->id, $current->location_id)) {
                session()->flash('message', 'Проход недоступен.');

                return;
            }

            if ($message = $this->detentionService->blockLeaving($current)) {
                session()->flash('message', $message);

                return;
            }

            if (! $this->influenceRequirements->allowsLocationGate($current->id, $gate->id)) {
                session()->flash('message', 'Для прохода недостаточно влияния на территории.');

                return;
            }

            if ($gate->shareItem !== null && $this->backpackService->getItem($current, $gate->shareItem) === null) {
                session()->flash('message', 'Проход закрыт. Нужен предмет: '.$gate->shareItem->name.'.');

                return;
            }

            $current->prev_location_id = $current->location_id;
            $current->location_id = $gate->to_location_id;
            $current->save();
        }, attempts: 3);
    }
}
