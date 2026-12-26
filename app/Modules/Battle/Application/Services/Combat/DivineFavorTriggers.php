<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Reputation\Application\Services\DivineFavorService;
use App\Modules\Reputation\Domain\Enums\DivineFavorType;
use App\Modules\Reputation\Infrastructure\Persistence\Models\Reputation;

/** «Милость богов» по репутации: шанс после удара игрока вылечить его, отравить цель или усилить атаку. */
class DivineFavorTriggers
{
    public function __construct(
        private readonly RandomizerInterface $random,
        private readonly BattleEffectService $effectService,
        private readonly DivineFavorService $divineFavorService,
    ) {}

    /**
     * Милости игрока на этот удар — читаются один раз до цикла хитов.
     *
     * @return list<array{reputation: Reputation, type: DivineFavorType, chance: int, percent: int, durationSeconds: int, permanent: bool}>
     */
    public function resolve(Player $player): array
    {
        return $this->divineFavorService->resolve($player);
    }

    /**
     * «Милость богов»: независимо от оружия/рун, по репутации с настроенной
     * божественной милостью — шанс на лечение себя (Богиня жизни), яд на
     * цель (Бог мёртвых) или временный баф атаки на себя (Бог войны). Все три
     * эффекта используют одну и ту же величину % — из текущего тира
     * репутации, либо фиксированную (feat_favor_percent), если подвиг
     * выполнен и милость стала постоянной.
     *
     * @param  list<array{reputation: Reputation, type: DivineFavorType, chance: int, percent: int, durationSeconds: int, permanent: bool}>  $divineFavors
     */
    public function apply(
        Player $player,
        MonsterOnLocation $locMonster,
        Battle $battle,
        array $divineFavors,
        int $effectiveHpMax,
        AttackResultDTO $result,
    ): void {
        foreach ($divineFavors as $favor) {
            if (! $this->random->chance($favor['chance'])) {
                continue;
            }

            match ($favor['type']) {
                DivineFavorType::HEAL => $this->applyDivineHeal($player, $battle, $favor, $effectiveHpMax, $result),
                DivineFavorType::POISON => $this->applyDivinePoison($player, $locMonster, $battle, $favor, $result),
                DivineFavorType::ATTACK_BUFF => $this->applyDivineAttackBuff($player, $battle, $favor, $result),
            };
        }
    }

    /** @param  array{reputation: Reputation, type: DivineFavorType, chance: int, percent: int, durationSeconds: int, permanent: bool}  $favor */
    private function applyDivineHeal(Player $player, Battle $battle, array $favor, int $effectiveHpMax, AttackResultDTO $result): void
    {
        $effect = Effect::where('slug', 'fiora_blessing_'.$favor['percent'])->first();
        if ($effect === null) {
            return;
        }

        $durationSeconds = $favor['durationSeconds'];
        $ticks = max(1, intdiv($durationSeconds, max(1, (int) $effect->tick_interval)));
        $totalHeal = max($ticks, (int) round($effectiveHpMax * $effect->value_per_tick / 100));
        $tickValue = max(1, (int) round($totalHeal / $ticks));

        $result->log(BattleLogTranslator::format(
            '<p><b class="color-buff">🙏 Милость «%s» нисходит на вас — тело начинает восстанавливаться!</b></p>',
            $favor['reputation']->name,
        ));

        $this->effectService->applyEffectToPlayer(
            $effect,
            $player,
            $battle,
            $result,
            $durationSeconds,
            $tickValue,
        );
    }

    /** @param  array{reputation: Reputation, type: DivineFavorType, chance: int, percent: int, durationSeconds: int, permanent: bool}  $favor */
    private function applyDivinePoison(Player $player, MonsterOnLocation $locMonster, Battle $battle, array $favor, AttackResultDTO $result): void
    {
        if ($locMonster->hp_now <= 0) {
            return;
        }

        $effect = Effect::where('slug', 'kairell_wrath_'.$favor['percent'])->first();
        if ($effect === null) {
            return;
        }

        $durationSeconds = $favor['durationSeconds'];
        $ticks = max(1, intdiv($durationSeconds, max(1, (int) $effect->tick_interval)));
        $totalDamage = max($ticks, (int) round($locMonster->hp_max * $effect->value_per_tick / 100));
        $tickValue = max(1, (int) round($totalDamage / $ticks));

        $result->log(BattleLogTranslator::format(
            '<p><b class="color-debuff">☠️ Милость «%s» отравляет %s!</b></p>',
            $favor['reputation']->name,
            BattleLogTranslator::contentName($locMonster->monster),
        ));

        $this->effectService->applyEffectToMonster(
            $effect,
            $locMonster,
            $battle,
            $result,
            $durationSeconds,
            $tickValue,
            sourceUserId: $player->user_id,
        );
    }

    /** @param  array{reputation: Reputation, type: DivineFavorType, chance: int, percent: int, durationSeconds: int, permanent: bool}  $favor */
    private function applyDivineAttackBuff(Player $player, Battle $battle, array $favor, AttackResultDTO $result): void
    {
        $effect = Effect::where('slug', 'divine_attack_buff_'.$favor['percent'])->first();
        if ($effect === null) {
            return;
        }

        $this->effectService->applyEffectToPlayer($effect, $player, $battle, $result, $favor['durationSeconds']);

        $result->log(BattleLogTranslator::format(
            '<p><b class="color-buff">⚔ Милость «%s» разгорается в вас яростью боя!</b></p>',
            $favor['reputation']->name,
        ));
    }
}
