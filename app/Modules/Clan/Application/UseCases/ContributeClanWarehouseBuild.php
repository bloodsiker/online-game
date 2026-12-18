<?php

declare(strict_types=1);

namespace App\Modules\Clan\Application\UseCases;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Clan\Domain\Contracts\TransactionManager;
use App\Modules\Clan\Domain\Models\ClanWarehouseContribution;
use App\Modules\Clan\Domain\Models\ClanWarehouseLevel;
use App\Modules\Clan\Domain\Services\ClanWarehouseBuildProgress;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemOnLocation;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use RuntimeException;

/** Игрок сдаёт монеты и предметы на постройку следующего уровня кланового хранилища. */
class ContributeClanWarehouseBuild
{
    public function __construct(
        private readonly ResolveClanContext $resolveClanContext,
        private readonly TransactionManager $transactionManager,
    ) {}

    /**
     * @param  array<int, int>  $amounts  ресурс (0 — монеты, иначе share_item_id) => сколько сдать
     */
    public function execute(User $user, array $amounts): string
    {
        $amounts = array_filter(array_map('intval', $amounts), static fn (int $amount): bool => $amount > 0);
        if ($amounts === []) {
            throw new RuntimeException('Укажите, что сдать на постройку.');
        }

        $context = $this->resolveClanContext->require($user);

        return $this->transactionManager->run(function () use ($user, $context, $amounts): string {
            $context = $this->resolveClanContext->lockForTreasury(user: $user, clanId: (int) $context->clan->id);
            $clan = $context->clan;
            $user = $context->user;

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
            $progress = ClanWarehouseBuildProgress::forLevel($level, $contributions);

            $given = [];
            foreach ($amounts as $resource => $amount) {
                if (! isset($progress->required[$resource])) {
                    continue;
                }
                $amount = min($amount, $progress->remaining($resource));
                if ($amount <= 0) {
                    continue;
                }
                $amount = $resource === ClanWarehouseContribution::MONEY
                    ? $this->takeMoney($user, $amount)
                    : $this->takeItems($user, $resource, $amount);
                if ($amount > 0) {
                    $given[$resource] = $amount;
                }
            }

            if ($given === []) {
                throw new RuntimeException('Нечего сдать: ресурс уже собран или его нет у вас.');
            }

            foreach ($given as $resource => $amount) {
                $row = ClanWarehouseContribution::query()->firstOrNew([
                    'clan_id' => $clan->id, 'level' => $levelNumber, 'user_id' => $user->id, 'share_item_id' => $resource,
                ]);
                $row->amount = (int) $row->amount + $amount;
                $row->save();
            }

            $names = $level->items->keyBy('share_item_id');
            $parts = [];
            foreach ($given as $resource => $amount) {
                $parts[] = $resource === ClanWarehouseContribution::MONEY
                    ? number_format($amount).' '.__('монет')
                    : ($names->get($resource)?->shareItem?->name ?? '#'.$resource).' × '.$amount;
            }
            $message = __('Вы сдали на постройку хранилища: :items.', ['items' => implode(', ', $parts)]);

            $contributions = ClanWarehouseContribution::query()->where('clan_id', $clan->id)->where('level', $levelNumber)->get();
            if (ClanWarehouseBuildProgress::forLevel($level, $contributions)->isComplete()) {
                $message .= ' '.__('Все ресурсы собраны — можно поднять уровень хранилища.');
            }

            return $message;
        });
    }

    private function takeMoney(User $user, int $amount): int
    {
        $amount = min($amount, (int) $user->money);
        if ($amount <= 0 || User::query()->whereKey($user->id)->where('money', '>=', $amount)->decrement('money', $amount) !== 1) {
            return 0;
        }
        $user->money = (int) $user->money - $amount;

        return $amount;
    }

    private function takeItems(User $user, int $shareItemId, int $amount): int
    {
        $rows = Backpack::query()->select('backpacks.*')
            ->join('items', 'items.id', '=', 'backpacks.item_id')
            ->where('backpacks.user_id', $user->id)->where('equipped', 0)
            ->where('items.share_item_id', $shareItemId)
            ->orderBy('backpacks.id')->lockForUpdate()->get();

        $taken = 0;
        foreach ($rows as $row) {
            if ($taken >= $amount) {
                break;
            }
            $used = min($amount - $taken, (int) $row->count);
            if ($used <= 0) {
                continue;
            }
            $taken += $used;
            if ($used >= (int) $row->count) {
                $row->delete();
                if (! Backpack::where('item_id', $row->item_id)->exists() && ! ItemOnLocation::where('item_id', $row->item_id)->exists()) {
                    Item::whereKey($row->item_id)->delete();
                }
            } else {
                $row->decrement('count', $used);
            }
        }

        return $taken;
    }
}
