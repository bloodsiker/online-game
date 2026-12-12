<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat\Boss\Mechanics;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\Combat\BattleEffectService;
use App\Modules\Battle\Application\Services\Combat\Boss\BossFightContext;
use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Monster\Infrastructure\Persistence\Models\BossMechanic;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;

/**
 * Массовый дебафф: накладывает эффект на всех живых игроков боя сразу.
 *
 * config:
 *   effect_type: 'silence'|'blind'|'stun'|'paralysis'|'poison'|'bleed'|'burn' (по умолчанию silence)
 *   value: float — сила (для blind — шанс промаха в %, для DoT — урон за тик)
 *   duration: int — секунды для control/silence/blind, тики для DoT
 *   cooldown_turns: int — повтор не чаще, чем раз в N ходов
 */
class MassDebuffMechanic extends BaseBossMechanic
{
    public function __construct(
        BossMechanic $mechanic,
        private readonly BattleEffectService $effectService,
    ) {
        parent::__construct($mechanic);
    }

    public function requiresAction(): bool
    {
        return true;
    }

    public function execute(BossFightContext $context): void
    {
        $type = $this->resolveEffectType();
        $value = (float) $this->getConfig('value', 0);
        $duration = max(1, (int) $this->getConfig('duration', 50));
        $actor = $context->getPlayer();

        $context->addLog(BattleLogTranslator::format(
            '<p><b class="color-debuff">%s %s обрушивает на всех героев: %s!</b></p>',
            $type->emoji(),
            BattleLogTranslator::contentName($context->getLocationMonster()->monster),
            $type->label(),
        ));

        $userIds = BattleDetail::query()
            ->where('battle_id', $context->getBattle()->id)
            ->whereNotNull('user_id')
            ->where('status', BattleDetailStatus::LIFE)
            ->pluck('user_id');

        foreach (Player::query()->whereIn('user_id', $userIds)->get() as $player) {
            // Строки лога о наложении видит только тот, кто сейчас бьёт; остальные получают эффект молча.
            $isActor = (int) $player->id === (int) $actor->id;
            $this->effectService->applyCustomEffectToPlayer(
                $type,
                $value,
                $duration,
                $isActor ? $actor : $player,
                $context->getBattle(),
                $isActor ? $context->getResult() : new AttackResultDTO,
            );
        }

        $this->markAsTriggered($context);
    }

    public function getDescription(): string
    {
        return sprintf('Босс накладывает на всех игроков эффект «%s»', $this->resolveEffectType()->label());
    }

    private function resolveEffectType(): ActiveEffectType
    {
        return ActiveEffectType::tryFrom((string) $this->getConfig('effect_type', 'silence')) ?? ActiveEffectType::SILENCE;
    }
}
