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
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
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
 *   percent_of_max_hp: float — для DoT: суммарный урон за всё время в % от максимума HP каждого игрока;
 *              duration тогда задаётся в секундах (делится на тики по game.player_heartbeat_seconds), value игнорируется
 *   effect_id: int — вместо effect_type накладывает готовый эффект из таблицы effects (например, дебафф характеристик
 *              через stat_modifiers); duration — секунды, value игнорируется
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
        $effect = $this->resolveEffectModel();
        if ($effect !== null) {
            $this->executeEffectModel($context, $effect);

            return;
        }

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

        $percent = max(0.0, (float) $this->getConfig('percent_of_max_hp', 0));
        $tickSeconds = max(1, (int) config('game.player_heartbeat_seconds', 10));
        $ticks = max(1, intdiv($duration, $tickSeconds));

        foreach (Player::query()->whereIn('user_id', $userIds)->get() as $player) {
            // Строки лога о наложении видит только тот, кто сейчас бьёт; остальные получают эффект молча.
            $isActor = (int) $player->id === (int) $actor->id;
            $isPercentDot = $percent > 0 && $type->isDoT();
            $this->effectService->applyCustomEffectToPlayer(
                $type,
                $isPercentDot ? $this->effectService->playerMaxHp($player) * $percent / 100 / $ticks : $value,
                $isPercentDot ? $ticks : $duration,
                $isActor ? $actor : $player,
                $context->getBattle(),
                $isActor ? $context->getResult() : new AttackResultDTO,
            );
        }

        $this->markAsTriggered($context);
    }

    private function executeEffectModel(BossFightContext $context, Effect $effect): void
    {
        $duration = max(1, (int) $this->getConfig('duration', 60));
        $actor = $context->getPlayer();

        $context->addLog(BattleLogTranslator::format(
            '<p><b class="color-debuff">%s обрушивает на всех героев: %s!</b></p>',
            BattleLogTranslator::contentName($context->getLocationMonster()->monster),
            BattleLogTranslator::contentName($effect),
        ));

        $userIds = BattleDetail::query()
            ->where('battle_id', $context->getBattle()->id)
            ->whereNotNull('user_id')
            ->where('status', BattleDetailStatus::LIFE)
            ->pluck('user_id');

        foreach (Player::query()->whereIn('user_id', $userIds)->get() as $player) {
            $isActor = (int) $player->id === (int) $actor->id;
            $this->effectService->applyEffectToPlayer(
                $effect,
                $isActor ? $actor : $player,
                $context->getBattle(),
                $isActor ? $context->getResult() : new AttackResultDTO,
                $duration,
            );
        }

        $this->markAsTriggered($context);
    }

    private function resolveEffectModel(): ?Effect
    {
        $effectId = (int) $this->getConfig('effect_id', 0);

        return $effectId > 0 ? Effect::query()->find($effectId) : null;
    }

    public function getDescription(): string
    {
        $effect = $this->resolveEffectModel();
        if ($effect !== null) {
            return sprintf('Босс накладывает на всех игроков эффект «%s»', BattleLogTranslator::contentName($effect));
        }

        return sprintf('Босс накладывает на всех игроков эффект «%s»', $this->resolveEffectType()->label());
    }

    private function resolveEffectType(): ActiveEffectType
    {
        return ActiveEffectType::tryFrom((string) $this->getConfig('effect_type', 'silence')) ?? ActiveEffectType::SILENCE;
    }
}
