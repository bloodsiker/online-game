<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\ItemUse\Handlers;

use App\Modules\Influence\Application\Services\MapInfluenceRequirementService;
use App\Modules\Item\Application\DTOs\UseItemResultDTO;
use App\Modules\Item\Application\ItemUse\ItemUseContext;
use App\Modules\Item\Application\ItemUse\ItemUseHandler;
use App\Modules\Item\Application\Services\BackpackItemConsumption;
use App\Modules\Item\Application\Services\ItemUsagePolicyService;
use App\Modules\Item\Domain\Exceptions\ItemUseRejectedException;
use App\Modules\Location\Domain\Contracts\LocationReadRepository;
use App\Modules\Location\Infrastructure\Persistence\Models\LocationGate;
use App\Modules\Quest\Application\Services\QuestProgressService;
use App\Modules\Structure\Prison\Application\Services\DetentionService;

/** Предмет-ключ открывает проход с текущей локации (location_gates.use_item). */
final class LocationGateUse implements ItemUseHandler
{
    /** Проход, найденный в supports(), — чтобы handle() не искал его повторно. */
    private ?ItemUseContext $gateFor = null;

    private ?LocationGate $gate = null;

    public function __construct(
        private readonly LocationReadRepository $locations,
        private readonly DetentionService $detention,
        private readonly MapInfluenceRequirementService $influenceRequirements,
        private readonly QuestProgressService $quests,
        private readonly ItemUsagePolicyService $usagePolicy,
        private readonly BackpackItemConsumption $consumption,
    ) {}

    public function supports(ItemUseContext $context): bool
    {
        return $this->gate($context) !== null;
    }

    public function handle(ItemUseContext $context): UseItemResultDTO
    {
        $gate = $this->gate($context);
        $user = $context->user;
        $backpack = $context->backpack;

        if ($detentionMessage = $this->detention->blockLeaving($user)) {
            throw new ItemUseRejectedException($detentionMessage, 403);
        }

        if (! $this->influenceRequirements->allowsLocationGate($user->id, $gate->id)) {
            throw new ItemUseRejectedException(__('Недостаточно влияния для прохода.'));
        }

        $questUsePlan = $this->quests->prepareItemUse($context->player, (int) $backpack->item->share_item_id);
        $this->usagePolicy->reserveUse($context->player, $backpack->item->itemInfo);
        $questUse = $this->quests->progressPreparedItemUse($questUsePlan);

        $user->prev_location_id = $user->location_id;
        $user->location_id = $gate->to_location_id;
        $user->save();

        $removed = false;
        $newCount = $backpack->count;
        if ($gate->consume_item) {
            ['removed' => $removed, 'count' => $newCount] = $this->consumption->consumeOne($backpack);
        }

        return new UseItemResultDTO([
            'status' => 'success',
            'removed' => $removed,
            'count' => $newCount,
            'teleport_url' => route('location'),
            'message' => $questUse['messages'][0] ?? null,
            'quest_messages' => $questUse['messages'],
        ]);
    }

    private function gate(ItemUseContext $context): ?LocationGate
    {
        if ($this->gateFor !== $context) {
            $this->gateFor = $context;
            $this->gate = $this->locations->findTeleportUseGate(
                (int) $context->backpack->item->share_item_id,
                (int) $context->user->location_id,
            );
        }

        return $this->gate;
    }
}
