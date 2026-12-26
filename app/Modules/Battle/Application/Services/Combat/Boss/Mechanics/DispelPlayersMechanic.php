<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat\Boss\Mechanics;

use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\Combat\Boss\BossFightContext;
use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossMechanic;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;

/**
 * Развеивание чар: снимает положительные эффекты (баффы, эликсиры, регенерацию) со всех живых
 * игроков боя. Дебаффы, яды и контроль не трогает; прилив опыта не снимается.
 *
 * config:
 *   cooldown_turns: int — повтор не чаще, чем раз в N ходов
 */
class DispelPlayersMechanic extends BaseBossMechanic
{
    public function __construct(
        BossMechanic $mechanic,
        private readonly PlayerStatService $statService,
    ) {
        parent::__construct($mechanic);
    }

    public function requiresAction(): bool
    {
        return true;
    }

    public function execute(BossFightContext $context): void
    {
        $userIds = BattleDetail::query()
            ->where('battle_id', $context->getBattle()->id)
            ->whereNotNull('user_id')
            ->where('status', BattleDetailStatus::LIFE)
            ->pluck('user_id');

        $removed = 0;
        foreach (Player::query()->whereIn('user_id', $userIds)->get() as $player) {
            $count = $this->dispel($player);
            if ($count > 0) {
                $removed += $count;
                $this->statService->invalidate($player);
            }
        }

        // Нечего стирать — босс не тратит действие и не уходит на перезарядку, повторит в следующем ходу.
        if ($removed === 0) {
            return;
        }

        $context->addLog(BattleLogTranslator::format(
            '<p><b class="color-debuff">🌪️ %s стирает с героев положительные эффекты: %d!</b></p>',
            BattleLogTranslator::contentName($context->getLocationMonster()->monster),
            $removed,
        ));

        $this->markAsTriggered($context);
    }

    public function getDescription(): string
    {
        return 'Босс стирает положительные эффекты со всех игроков';
    }

    private function dispel(Player $player): int
    {
        $effects = PlayerActiveEffect::query()
            ->with('effect:id,type')
            ->where('player_id', $player->id)
            ->get()
            ->filter(fn (PlayerActiveEffect $active): bool => $this->isBeneficial($active));

        $effects->each->delete();

        return $effects->count();
    }

    private function isBeneficial(PlayerActiveEffect $active): bool
    {
        return match (true) {
            $active->type === ActiveEffectType::REGEN => true,
            $active->type !== null => false,
            default => $active->effect !== null && $active->effect->type !== 'debuff',
        };
    }
}
