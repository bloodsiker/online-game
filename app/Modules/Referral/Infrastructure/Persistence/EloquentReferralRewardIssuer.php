<?php

declare(strict_types=1);

namespace App\Modules\Referral\Infrastructure\Persistence;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\Item\Domain\Services\InstantItemRewardService;
use App\Modules\Referral\Domain\Contracts\ReferralRewardIssuer;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Domain\Services\WalletBalanceLimits;
use App\Modules\User\Infrastructure\Persistence\Models\User;

final class EloquentReferralRewardIssuer implements ReferralRewardIssuer
{
    public function __construct(private readonly InstantItemRewardService $instantRewards = new InstantItemRewardService) {}

    public function grantGold(int $userId, int $amount): void
    {
        $this->credit(userId: $userId, currency: 'money', amount: $amount);
    }

    public function grantDiamonds(int $userId, int $amount): void
    {
        $this->credit(userId: $userId, currency: 'diamond', amount: $amount);
    }

    private function credit(int $userId, string $currency, int $amount): void
    {
        $max = WalletBalanceLimits::MAX_BALANCE;
        if ($amount < 1 || $amount > $max || User::whereKey($userId)->where($currency, '<=', $max - $amount)->increment($currency, $amount) !== 1) {
            throw new \RuntimeException('Реферальная награда превышает допустимый баланс кошелька.');
        }
    }

    public function grantItem(int $userId, int $shareItemId, int $count): void
    {
        $user = User::find($userId);

        if ($user === null) {
            throw new \RuntimeException('Получатель реферальной награды недоступен.');
        }

        // Предметы-«наличные» (например, «Горстка монет») не кладём в рюкзак: сразу конвертируем в валюту на счёт.
        $shareItem = ShareItem::query()->with('instantReward')->find($shareItemId);
        if ($shareItem?->instantReward !== null) {
            $this->instantRewards->grant($user, $shareItem, $count);

            return;
        }

        if ($shareItem === null) {
            throw new \RuntimeException('Предмет реферальной награды не найден.');
        }

        // Стакающиеся предметы докладываются в уже имеющуюся стопку, остальные — по одному в ячейку.
        app(BackpackService::class)->giveItemsByShareItem($user, $shareItem, $count);
    }
}
