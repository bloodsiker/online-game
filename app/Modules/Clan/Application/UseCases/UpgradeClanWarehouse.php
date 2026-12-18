<?php

declare(strict_types=1);

namespace App\Modules\Clan\Application\UseCases;

use App\Modules\Clan\Domain\Contracts\TransactionManager;
use App\Modules\Clan\Domain\Enums\ClanLogAction;
use App\Modules\Clan\Domain\Models\ClanWarehouseContribution;
use App\Modules\Clan\Domain\Models\ClanWarehouseLevel;
use App\Modules\Clan\Domain\Services\ClanLogService;
use App\Modules\Clan\Domain\Services\ClanWarehouseBuildProgress;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use RuntimeException;

/** Поднять уровень кланового хранилища, когда все ресурсы уровня собраны. */
class UpgradeClanWarehouse
{
    public function __construct(
        private readonly ResolveClanContext $resolveClanContext,
        private readonly TransactionManager $transactionManager,
        private readonly ClanLogService $clanLogService,
    ) {}

    public function execute(User $user): string
    {
        $context = $this->resolveClanContext->require($user);

        return $this->transactionManager->run(function () use ($user, $context): string {
            $context = $this->resolveClanContext->lockForTreasury(user: $user, clanId: (int) $context->clan->id);
            $clan = $context->clan;

            if (! $clan->hasPaidTax()) {
                throw new RuntimeException('Клановое хранилище заблокировано до оплаты ежемесячного налога.');
            }

            $levelNumber = (int) $clan->warehouse_level + 1;
            $level = ClanWarehouseLevel::with('items')->where('level', $levelNumber)->first();
            if ($level === null) {
                throw new RuntimeException('Хранилище клана построено до максимального уровня.');
            }

            $contributions = ClanWarehouseContribution::query()
                ->where('clan_id', $clan->id)->where('level', $levelNumber)->lockForUpdate()->get();
            if (! ClanWarehouseBuildProgress::forLevel($level, $contributions)->isComplete()) {
                throw new RuntimeException('Собраны не все ресурсы для следующего уровня хранилища.');
            }

            $clan->warehouse_level = $levelNumber;
            $clan->warehouse_capacity = max((int) $clan->warehouse_capacity, (int) $level->capacity);
            $clan->save();
            $this->clanLogService->write($clan, $context->user, ClanLogAction::WAREHOUSE_UPGRADED, (string) $levelNumber);

            return __('Хранилище клана построено до уровня :level! Вместимость: :capacity.', [
                'level' => $levelNumber, 'capacity' => $clan->warehouse_capacity,
            ]);
        });
    }
}
