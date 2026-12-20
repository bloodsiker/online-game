<?php

declare(strict_types=1);

namespace App\Modules\GodTreasury\Application\UseCases;

use App\Modules\Backpack\Domain\Services\BackpackService;
use App\Modules\GodTreasury\Application\Services\GodTreasuryKeyGuard;
use App\Modules\GodTreasury\Domain\Enums\TreasuryPhase;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRun;
use App\Modules\GodTreasury\Infrastructure\Persistence\Models\GodTreasuryRunMechanism;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/** Кнопка «Открыть механизм» на клетке печати: подходящий ключ открывает её и исчезает, чужой остаётся в руках. */
final readonly class OpenMechanism
{
    public function __construct(
        private BackpackService $backpack,
        private GodTreasuryKeyGuard $keys,
    ) {}

    public function execute(User $user): string
    {
        return DB::transaction(function () use ($user): string {
            $user = User::without('player')->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $run = GodTreasuryRun::query()->with('mechanisms.slot')->where('user_id', $user->id)->lockForUpdate()->first();
            if ($run === null || ! $run->isPhaseActive(TreasuryPhase::Keys)) {
                return __('Время поиска ключей истекло.');
            }
            /** @var GodTreasuryRunMechanism|null $mechanism */
            $mechanism = $run->mechanisms->first(static fn (GodTreasuryRunMechanism $m): bool => (int) $m->slot?->location_id === (int) $user->location_id);
            if ($mechanism === null) {
                return __('Здесь нет механизма.');
            }
            if ($mechanism->opened_at !== null) {
                return __('Механизм уже открыт.');
            }
            $held = $this->keys->heldKey($user);
            if ($held === null) {
                return __('Нужен ключ.');
            }
            if ((int) $held->item->share_item_id !== (int) $mechanism->key_share_item_id) {
                return __(':key не подошёл к этой печати.', ['key' => (string) $held->item?->itemInfo?->name]);
            }

            $this->backpack->removeItem($user, (int) $held->item_id, 1);
            $mechanism->update(['opened_at' => now()]);

            return $run->mechanisms->every(static fn (GodTreasuryRunMechanism $m): bool => $m->opened_at !== null)
                ? __('Все печати открыты. Дверь в зал открыта!')
                : __('Печать открыта.');
        });
    }
}
