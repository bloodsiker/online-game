<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Services;

use App\Modules\Influence\Application\Services\MapInfluenceBonusService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerEquipment;
use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Premium\Domain\Enums\PremiumBonus;
use App\Modules\Share\Domain\Enums\GatheringToolFamily;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;

/**
 * Инструменты в руках и бонусы к добыче: скорость (инструмент + влияние на карте + премиум)
 * и шанс двойной добычи.
 */
final class GatheringToolBonuses
{
    public function __construct(
        private readonly ?MapInfluenceBonusService $influenceBonuses = null,
        private readonly ?PremiumBonusService $premiumBonuses = null,
    ) {}

    /**
     * Предметы в руках игрока — один запрос; результат передаётся в остальные методы,
     * чтобы не читать экипировку на каждый ресурс карты.
     *
     * @return list<ShareItem>
     */
    public function handItems(Player $player): array
    {
        $equipment = PlayerEquipment::query()
            ->where('player_id', $player->id)
            ->with(['handLeft.itemInfo', 'handRight.itemInfo'])
            ->first();

        return array_values(array_filter(
            [$equipment?->handLeft?->itemInfo, $equipment?->handRight?->itemInfo],
            static fn (?ShareItem $item): bool => $item !== null,
        ));
    }

    /**
     * Наибольший gathering_speed_bonus_percent среди инструментов нужного семейства в руках,
     * либо null, если такого инструмента нет.
     *
     * @param  list<ShareItem>  $handItems
     */
    public function toolSpeedPercent(array $handItems, ?string $toolFamily): ?int
    {
        return $this->bestOf($handItems, $toolFamily, static fn (ShareItem $item): int => (int) $item->gathering_speed_bonus_percent);
    }

    /**
     * Наибольший gathering_double_chance_percent среди инструментов нужного семейства в руках,
     * либо null, если такого инструмента нет.
     *
     * @param  list<ShareItem>  $handItems
     */
    public function doubleChancePercent(array $handItems, ?string $toolFamily): ?int
    {
        return $this->bestOf($handItems, $toolFamily, static fn (ShareItem $item): int => (int) $item->gathering_double_chance_percent);
    }

    /**
     * Ускорение добычи в процентах: инструмент + влияние клана на карте + премиум.
     *
     * @param  list<ShareItem>  $handItems
     */
    public function speedPercent(array $handItems, ShareItem $resource, int $userId, int $mapId): float
    {
        return ($this->toolSpeedPercent($handItems, $resource->gathering_tool_family) ?? 0)
            + ($this->influenceBonuses?->for($userId, $mapId)->gatheringSpeedPercent ?? 0)
            + $this->premium()->value($userId, PremiumBonus::GATHERING_SPEED);
    }

    /** Прибавка к шансу побочных ресурсов: влияние на карте + премиум. */
    public function bonusResourceChancePercent(int $userId, int $mapId): float
    {
        return ($this->influenceBonuses?->for($userId, $mapId)->bonusResourceChancePercent ?? 0)
            + $this->premium()->value($userId, PremiumBonus::BONUS_RESOURCE);
    }

    public function effectiveSeconds(ShareItem $resource, float $bonusPercent): int
    {
        $base = max(1, (int) $resource->gathering_time_seconds);
        $multiplier = 1 - min(100, max(0, $bonusPercent)) / 100;

        return max(1, (int) round($base * $multiplier));
    }

    public function familyLabel(?string $toolFamily): string
    {
        $label = GatheringToolFamily::tryFrom((string) $toolFamily)?->label();

        return $label === null ? __('неизвестный инструмент') : __($label);
    }

    /**
     * @param  list<ShareItem>  $handItems
     * @param  callable(ShareItem): int  $value
     */
    private function bestOf(array $handItems, ?string $toolFamily, callable $value): ?int
    {
        if ($toolFamily === null) {
            return null;
        }
        $values = [];
        foreach ($handItems as $item) {
            if ($item->tool_family === $toolFamily) {
                $values[] = max(0, $value($item));
            }
        }

        return $values === [] ? null : max($values);
    }

    private function premium(): PremiumBonusService
    {
        return $this->premiumBonuses ?? app(PremiumBonusService::class);
    }
}
