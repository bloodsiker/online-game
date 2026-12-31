<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\MonsterLootService;
use App\Modules\Battle\Application\Services\TrainingDummyService;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Application\Services\PlayerRunePassiveService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Reputation\Application\Services\CityGuardPerksService;
use App\Modules\Share\Domain\Enums\CombatPassiveType;

/**
 * Атакующие пассивки рун и оружия игрока: «Двойной удар», «Цепная атака», «Ярость», а также отражение урона
 * пассивкой монстра и подпись источника пассивки в логе. Вызывается из AttackService внутри транзакции боя.
 */
readonly class OffensiveRunePassives
{
    public function __construct(
        private BattleEffectService $effectService,
        private RandomizerInterface $random,
        private PlayerRunePassiveService $runePassiveService,
        private BossHitDefenses $bossDefenses,
        private MonsterKillHandler $killHandler,
        private TrainingDummyService $trainingDummies,
        private MonsterExperienceService $monsterExperience,
        private PlayerHitLog $hitText,
        private MonsterLootService $monsterLootService = new MonsterLootService,
        private CityGuardPerksService $guardPerks = new CityGuardPerksService,
    ) {}

    /**
     * Триггеры пассивок рун при успешной атаке игрока: Вампиризм (лечение %
     * от урона), Оглушение (шанс оглушить моба на 10 секунд), Двойной удар (шанс
     * повторить урон этого хита) и Цепная атака (шанс задеть второго живого
     * моба в этом же бою за 50% урона). Реагируют строго на реально
     * нанесённый урон, поэтому применяются уже после вычитания HP у моба.
     *
     * $handSide — рука, нанёсшая именно этот хит (см. FightHitDTO::getHandSide()):
     * пассивка руны из оружия в другой руке при дуал-вилде не участвует —
     * только руны этого оружия и руны вне рук (броня и т.п.).
     *
     * @param  list<array{type: CombatPassiveType, value: int, runeName: string, itemName: string, handSide: ?string}>  $runePassives
     */
    public function applyOffensiveRunePassives(
        Player $player,
        MonsterOnLocation $locMonster,
        Battle $battle,
        int $damage,
        FightHitDTO $hit,
        bool $isBoss,
        array $runePassives,
        float $xpMultiplier,
        int $effectiveHpMax,
        AttackResultDTO $result,
    ): void {
        if ($runePassives === []) {
            return;
        }
        $handSide = $hit->getHandSide();

        $vampirism = $this->runePassiveService->totalValue($runePassives, CombatPassiveType::VAMPIRISM, $handSide);
        if ($vampirism > 0 && $this->random->chance($vampirism)) {
            $heal = max(1, (int) round($damage * 0.10));
            $before = $player->hp_now;
            $player->hp_now = min($effectiveHpMax, $player->hp_now + $heal);
            $actualHeal = $player->hp_now - $before;

            if ($actualHeal > 0) {
                $result->log(BattleLogTranslator::format(
                    '<p><b class="color-buff">🩸 %s: вампиризм восстанавливает вам %d HP!</b></p>',
                    $this->passiveSourceName($runePassives, CombatPassiveType::VAMPIRISM, $handSide),
                    $actualHeal
                ));
            }
        }

        $stun = $this->runePassiveService->totalValue($runePassives, CombatPassiveType::STUN, $handSide);
        if ($stun > 0 && $locMonster->hp_now > 0 && $this->random->chance($stun)) {
            $this->effectService->applyCustomEffectToMonster(
                ActiveEffectType::STUN,
                0,
                10,
                $locMonster,
                $battle,
                $result,
            );
        }

        $doubleStrike = $this->runePassiveService->totalValue($runePassives, CombatPassiveType::DOUBLE_STRIKE, $handSide);
        if ($doubleStrike > 0 && $locMonster->hp_now > 0 && $this->random->chance($doubleStrike)) {
            $source = $this->passiveSourceName($runePassives, CombatPassiveType::DOUBLE_STRIKE, $handSide);
            $this->applyDoubleStrike($player, $locMonster, $battle, $hit, $isBoss, $source, $runePassives, $xpMultiplier, $effectiveHpMax, $result);
        }

        $chainAttack = $this->runePassiveService->totalValue($runePassives, CombatPassiveType::CHAIN_ATTACK, $handSide);
        if ($chainAttack > 0 && $this->random->chance($chainAttack)) {
            $source = $this->passiveSourceName($runePassives, CombatPassiveType::CHAIN_ATTACK, $handSide);
            $this->applyChainAttack($player, $locMonster, $battle, $damage, $source, $xpMultiplier, $result);
        }
    }

    /**
     * «Подвійний удар» руни — окремий новий удар тією ж зброєю: свій кидок урону, криту й ухилення,
     * далі той самий шлях, що й звичайний удар (бонуси люті/варти, захист боса, відбиття монстра).
     * Сам нічого не запускає: ні інших пасивок рун (ще один подвійний удар, оглушення, ланцюг,
     * вампіризм), ні ефектів закляття — щоб не було ланцюжків спрацювань.
     *
     * @param  list<array{type: CombatPassiveType, value: int, runeName: string, itemName: string, handSide: ?string}>  $runePassives
     */
    private function applyDoubleStrike(
        Player $player,
        MonsterOnLocation $locMonster,
        Battle $battle,
        FightHitDTO $hit,
        bool $isBoss,
        string $source,
        array $runePassives,
        float $xpMultiplier,
        int $effectiveHpMax,
        AttackResultDTO $result,
    ): void {
        $second = $hit->reroll();
        if ($second === null) {
            return; // магія та інші неповторювані удари
        }

        $result->log(BattleLogTranslator::format('<p><b class="color-red">⚔ %s: двойной удар!</b></p>', $source));

        if ($second->isDodge() || $second->getDamage() <= 0) {
            $this->trackDummyMiss($locMonster, $battle, $player);
            $result->log($this->hitText->line($second, $locMonster, miss: true));

            return;
        }

        $damage = $this->applyRageBonus($player, $second->getDamage(), $runePassives, $effectiveHpMax);
        $damage = $this->guardPerks->boostOutgoingDamage((int) $player->id, $damage);

        if ($isBoss) {
            $damage = $this->bossDefenses->apply($battle, $locMonster, $player, $second, $damage, $result) ?? 0;
            if ($damage <= 0) {
                return;
            }
        }

        $exp = $this->calculateExperience($player, $locMonster->monster, min($locMonster->hp_now, $damage), $locMonster->hp_max, $xpMultiplier);

        $this->monsterLootService->damage($locMonster, $damage, $player->user_id, $battle->id);
        $this->trackDummyHit($locMonster, $battle, $player, $damage, $second->isCritical());
        $this->awardMonsterExperience($player, $locMonster->monster, $exp);
        $this->applyMonsterReflectPassive($locMonster->monster, $player, $damage, $result);

        $result->log($this->hitText->line($second, $locMonster, damage: $damage, exp: $exp));
    }

    /**
     * Встроенная пассивка «Отражение» у МОНСТРА (monsters.passive_type===
     * CombatPassiveType::REFLECT) — зеркально applyVampirism() в
     * MonsterAttackService, но срабатывает от удара ИГРОКА по монстру, а
     * не удара монстра по игроку: монстр возвращает % только что
     * нанесённого ему урона игроку как входящий урон. Без своего шанса
     * срабатывания — действует от каждого удара, passive_value задаёт
     * саму величину, не вероятность (тот же принцип, что и у вампиризма).
     *
     * НЕ путать с reflectDamage() выше — тот readState из
     * battle.boss_metadata (временный боссовый баф «отражение», задаётся
     * механикой боя на несколько ходов), этот — постоянная пассивка
     * обычного монстра.
     */
    public function applyMonsterReflectPassive(
        Monster $monster,
        Player $player,
        int $damage,
        AttackResultDTO $result,
    ): void {
        if ($monster->passive_type !== CombatPassiveType::REFLECT || ($monster->passive_value ?? 0) <= 0 || $damage <= 0) {
            return;
        }

        $reflected = max(1, (int) round($damage * $monster->passive_value / 100));
        $before = $player->hp_now;
        $player->hp_now = max(0, $player->hp_now - $reflected);
        $actualReflected = $before - $player->hp_now;

        if ($actualReflected > 0) {
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-reflect">🔁 %s отражает удар! Вы получаете %d урона!</b></p>',
                $monster->name,
                $actualReflected,
            ));
        }
    }

    /**
     * Название источника сработавшей пассивки для лога: руна («Руна Ярости») или, у премиум-оружия
     * со встроенной пассивкой, само оружие («Лук Ветра») — чтобы лог не писал «руна» там, где её нет.
     */
    public function passiveSourceName(array $runePassives, CombatPassiveType $type, ?string $handSide): string
    {
        $source = $this->runePassiveService->pickSource($runePassives, $type, $handSide);

        return $source !== null
            ? BattleLogTranslator::contentName($source['source'])
            : BattleLogTranslator::format('Руна');
    }

    /**
     * Цепная атака: находит другого живого моба в этом же бою (не текущую
     * цель) и наносит ему 50% урона этого хита.
     */
    private function applyChainAttack(
        Player $player,
        MonsterOnLocation $locMonster,
        Battle $battle,
        int $damage,
        string $source,
        float $xpMultiplier,
        AttackResultDTO $result,
    ): void {
        $secondTarget = BattleDetail::whereNotNull('location_monster_id')
            ->where('battle_id', $battle->id)
            ->where('location_monster_id', '!=', $locMonster->id)
            ->where('status', BattleDetailStatus::LIFE)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        $secondMonster = $secondTarget === null ? null : MonsterOnLocation::query()
            ->with('monster')->whereKey($secondTarget->location_monster_id)->lockForUpdate()->first();

        if (! $secondMonster || ! $secondMonster->active || $secondMonster->hp_now <= 0) {
            return;
        }

        // Боссов цепная атака не добивает: их смерть обрабатывается только ударом по цели.
        $canKill = ! $secondMonster->monster->isBoss() && ! $secondMonster->isClanBoss();
        $chainDamage = max(1, (int) round($damage * 0.5));
        $chainDamage = min(max(0, $secondMonster->hp_now - ($canKill ? 0 : 1)), $chainDamage);
        if ($chainDamage <= 0) {
            return;
        }
        $exp = $this->calculateExperience($player, $secondMonster->monster, $chainDamage, $secondMonster->hp_max, $xpMultiplier);

        $this->monsterLootService->damage($secondMonster, $chainDamage, $player->user_id, $battle->id);
        $secondMonster->save();
        $this->awardMonsterExperience($player, $secondMonster->monster, $exp);

        $result->log(BattleLogTranslator::format(
            '<p><b class="color-purple">🔗 %s: цепная атака поражает %s! <br>Повреждения: %d (ваш опыт +%d)</b></p>',
            $source,
            BattleLogTranslator::contentName($secondMonster->monster),
            $chainDamage,
            $exp
        ));

        // Без этого второй моб оставался «живым» с 0 HP: его нельзя атаковать, и бой не завершался.
        if ($secondMonster->hp_now <= 0) {
            $this->killHandler->handle($player, $secondMonster, $secondTarget, $result);
        }
    }

    /**
     * Ярость: пока HP игрока ниже 30% от эффективного максимума (с учётом
     * экипировки), урон этого хита увеличивается на суммарный % пассивки.
     */
    public function applyRageBonus(Player $player, int $damage, array $runePassives, int $effectiveHpMax): int
    {
        $rage = $this->runePassiveService->totalValue($runePassives, CombatPassiveType::RAGE);

        if ($rage <= 0) {
            return $damage;
        }

        if ($effectiveHpMax <= 0 || $player->hp_now / $effectiveHpMax >= 0.30) {
            return $damage;
        }

        return (int) round($damage * (1 + $rage / 100));
    }

    /** Тренировочное чучело: копим статистику удара и усталость игрока. */
    private function trackDummyHit(MonsterOnLocation $locMonster, Battle $battle, Player $player, int $damage, bool $critical): void
    {
        if ($locMonster->monster->isTrainingDummy()) {
            $this->trainingDummies->recordHit($battle, $player, $damage, $critical);
        }
    }

    private function trackDummyMiss(MonsterOnLocation $locMonster, Battle $battle, Player $player): void
    {
        if ($locMonster->monster->isTrainingDummy()) {
            $this->trainingDummies->recordMiss($battle, $player);
        }
    }

    private function calculateExperience(Player $player, Monster $monster, int $damage, int $monsterMaxHp, float $xpMultiplier = 1.0): int
    {
        return $this->monsterExperience->calculate($player, $monster, $damage, $monsterMaxHp, $xpMultiplier);
    }

    private function awardMonsterExperience(Player $player, Monster $monster, int $experience): void
    {
        $this->monsterExperience->award($player, $monster, $experience);
    }
}
