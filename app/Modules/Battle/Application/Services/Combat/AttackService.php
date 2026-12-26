<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\BattlePhraseBook;
use App\Modules\Battle\Application\Services\ElementalHitText;
use App\Modules\Battle\Application\Services\MonsterLootService;
use App\Modules\Battle\Application\Services\TrainingDummyService;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Application\Services\PlayerLevelUpService;
use App\Modules\Player\Application\Services\PlayerRestrictionService;
use App\Modules\Player\Application\Services\PlayerRunePassiveService;
use App\Modules\Player\Application\Services\PlayerSkillService;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Reputation\Application\Services\CityGuardPerksService;
use App\Modules\Share\Domain\Enums\CombatPassiveType;

readonly class AttackService
{
    public function __construct(
        private AttackStrategyResolver $resolver,
        private PlayerSkillService $playerSkillService,
        private BattleEffectService $effectService,
        private PlayerRunePassiveService $runePassiveService,
        private PlayerStatService $statService,
        private RandomizerInterface $random,
        private PlayerLevelUpService $levelUpService,
        private HitCalculator $hitCalc,
        private TrainingDummyService $trainingDummies,
        private MonsterExperienceService $monsterExperience,
        private SpellDotCalculator $spellDots,
        private PlayerRestrictionService $restrictions,
        private BossHitDefenses $bossDefenses,
        private DivineFavorTriggers $divineFavors,
        private MonsterKillHandler $killHandler,
        private MonsterLootService $monsterLootService = new MonsterLootService,
        private ?BattlePhraseBook $phraseBook = null,
        private CityGuardPerksService $guardPerks = new CityGuardPerksService,
    ) {}

    public function execute(Player $player, MonsterOnLocation $locMonster, int $action, Battle $battle, float $xpMultiplier = 1.0): AttackResultDTO
    {
        $result = new AttackResultDTO;

        // Restore HP the monster would have regenerated since the last attack
        $locMonster->regenerate();

        $strategy = $this->resolver->resolve($player, $locMonster, $action, $battle);

        $isBoss = $locMonster->monster->isBoss();
        $runePassives = $this->runePassiveService->resolve($player);
        $divineFavors = $this->divineFavors->resolve($player);
        $effectiveHpMax = $this->statService->resolve($player)->getHpMax();
        // Ослепление (например, Пепельная буря): удар и заклинание могут уйти в пустоту.
        $blindMissChance = $this->restrictions->blindMissChance($player);

        /** @var FightHitDTO $hit */
        foreach ($strategy->getHits() as $hit) {
            if ($hit->isCantCast()) {
                $result->log(sprintf('<p><b class="color-info">%s</b></p>', $hit->getMessage()));

                continue;
            }

            if ($blindMissChance > 0 && ! $hit->isDodge() && $hit->getDamage() > 0
                && $this->random->chance($blindMissChance)) {
                $this->trackDummyMiss($locMonster, $battle, $player);
                $result->log($this->hitLog($hit, $locMonster, miss: true));
                $result->log(BattleLogTranslator::format('<p class="color-debuff">🌫️ Пепел застилает глаза — вы промахнулись!</p>'));

                continue;
            }

            if ($hit->isDodge()) {
                $this->trackDummyMiss($locMonster, $battle, $player);
                $result->log($this->hitLog($hit, $locMonster, miss: true));

                continue;
            }

            // Бафф-хит (damage=0): применяем эффекты на себя и выходим
            if ($hit->getDamage() === 0) {
                if ($hit->getMagicSkill() !== null) {
                    $this->playerSkillService->gainSpellExperience($player, $hit->getMagicSkill());
                }
                if ($hit->getMessage()) {
                    $result->log(sprintf('<p class="color-buff">%s</p>', $hit->getMessage()));
                }
                foreach ($hit->getSelfAppliedEffects() as $effect) {
                    $this->effectService->applyEffectToPlayer(
                        $effect,
                        $player,
                        $battle,
                        $result,
                        (int) $effect->pivot->duration_seconds,
                    );
                    $result->log(BattleLogTranslator::format(
                        '<p>Заклинание %s наложило на вас: <b class="color-purple">%s</b></p>',
                        BattleLogTranslator::contentName($hit->getMagicSkill()),
                        BattleLogTranslator::contentName($effect)
                    ));
                }

                continue;
            }

            $damage = $this->applyRageBonus($player, $hit->getDamage(), $runePassives, $effectiveHpMax);
            // «Благословение стражи»: +% урона по монстрам от ранга репутации «Городская стража».
            $damage = $this->guardPerks->boostOutgoingDamage((int) $player->id, $damage);

            if ($isBoss && $battle) {
                $passed = $this->bossDefenses->apply($battle, $locMonster, $player, $hit, $damage, $result);

                if ($passed === null) {
                    // Урон сконвертовано в лікування — нараховуємо досвід лише за спробу атаки
                    $exp = $this->calculateExperience($player, $locMonster->monster, 1, $locMonster->hp_max, $xpMultiplier);
                    $this->awardMonsterExperience($player, $locMonster->monster, $exp);

                    continue;
                }
                if ($passed <= 0) {
                    continue;
                }
                $damage = $passed;
            }

            $exp = $this->calculateExperience($player, $locMonster->monster, min($locMonster->hp_now, $damage), $locMonster->hp_max, $xpMultiplier);

            $this->monsterLootService->damage($locMonster, $damage, $player->user_id, $battle->id);
            $this->trackDummyHit($locMonster, $battle, $player, $damage, $hit->isCritical());
            $this->awardMonsterExperience($player, $locMonster->monster, $exp);
            $this->applyMonsterReflectPassive($locMonster->monster, $player, $damage, $result);

            $hit->getMagicSkill() !== null
                ? $this->playerSkillService->gainSpellExperience($player, $hit->getMagicSkill())
                : $this->playerSkillService->gainExperienceSkill($player, $hit->getSkill(), $hit->getWeapon());

            $result->log($this->hitLog($hit, $locMonster, damage: $damage, exp: $exp));

            if (! $hit->getAppliedEffects()->isEmpty()) {
                foreach ($hit->getAppliedEffects() as $applied) {
                    $this->effectService->applyEffectToMonster(
                        $applied['effect'],
                        $locMonster,
                        $battle,
                        $result,
                        (int) $applied['effect']->pivot->duration_seconds,
                        // Периодический урон — доля удара или макс. HP цели (см. SpellDotCalculator); остальным эффектам остаётся прежнее значение.
                        $this->spellDots->tickValue(
                            $applied['effect'],
                            $applied['effect']->pivot->power_percent !== null ? (float) $applied['effect']->pivot->power_percent : null,
                            $applied['effect']->pivot->power_basis,
                            $damage,
                            (int) $locMonster->hp_max,
                            (int) $applied['effect']->pivot->duration_seconds,
                        ) ?? $applied['tickValue'],
                        sourceUserId: $player->user_id,
                    );

                    $result->log(BattleLogTranslator::format(
                        '<p>%s получил эффект от вашего заклинания %s: <b class="color-purple">%s</b></p>',
                        BattleLogTranslator::contentName($locMonster->monster),
                        BattleLogTranslator::contentName($hit->getMagicSkill()),
                        BattleLogTranslator::contentName($applied['effect'])
                    ));
                }
            }

            $this->applyOffensiveRunePassives($player, $locMonster, $battle, $damage, $hit, $isBoss, $runePassives, $xpMultiplier, $effectiveHpMax, $result);
            $this->divineFavors->apply($player, $locMonster, $battle, $divineFavors, $effectiveHpMax, $result);
        }

        return $result;
    }

    /**
     * Пассивка «Контратака»: после уклонения от физической атаки монстра — шанс ударить в ответ
     * на 50% урона оружия (свой бросок урона/крита/уклонения монстра, броня с учётом пробивания).
     * У босса удар проходит его защиту, как обычный. Никаких других пассивок и эффектов не запускает.
     */
    public function counterAttack(Player $player, MonsterOnLocation $locMonster, Battle $battle, float $xpMultiplier, AttackResultDTO $result): void
    {
        if ($locMonster->hp_now <= 0 || $player->hp_now <= 0) {
            return;
        }

        $runePassives = $this->runePassiveService->resolve($player);
        $chance = $this->runePassiveService->totalValue($runePassives, CombatPassiveType::COUNTER_ATTACK);
        if ($chance <= 0 || ! $this->random->chance($chance)) {
            return;
        }

        $source = $this->passiveSourceName($runePassives, CombatPassiveType::COUNTER_ATTACK, null);
        $sheet = $this->statService->resolve($player);
        // Бьём рукой с большим уроном (оружие; без оружия — кулак)
        [$min, $max] = $sheet->getRightHandMaxDmg() > $sheet->getLeftHandMaxDmg()
            ? [$sheet->getRightHandMinDmg(), $sheet->getRightHandMaxDmg()]
            : [$sheet->getLeftHandMinDmg(), $sheet->getLeftHandMaxDmg()];
        $hit = $this->hitCalc->hit($sheet, $locMonster->monster, $min, $max);

        if ($hit->isDodge() || $hit->getDamage() <= 0) {
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-red">↩ %s: контратака!</b> %s <b class="color-green">уклоняется</b>.</p>',
                $source,
                BattleLogTranslator::contentName($locMonster->monster),
            ));

            return;
        }

        $damage = max(1, (int) round($hit->getDamage() * 0.5));
        $damage = $this->guardPerks->boostOutgoingDamage((int) $player->id, $damage);

        if ($locMonster->monster->isBoss()) {
            $damage = $this->bossDefenses->apply($battle, $locMonster, $player, $hit, $damage, $result) ?? 0;
            if ($damage <= 0) {
                return;
            }
        }

        $exp = $this->calculateExperience($player, $locMonster->monster, min($locMonster->hp_now, $damage), $locMonster->hp_max, $xpMultiplier);
        $this->monsterLootService->damage($locMonster, $damage, $player->user_id, $battle->id);
        $this->awardMonsterExperience($player, $locMonster->monster, $exp);
        $this->applyMonsterReflectPassive($locMonster->monster, $player, $damage, $result);

        $result->log(BattleLogTranslator::format(
            $hit->isCritical()
                ? '<p><b class="color-red">↩ %s: контратака! Критический удар по %s — <b>%d</b> урона (опыт +%d)</b></p>'
                : '<p><b class="color-red">↩ %s: контратака!</b> Вы наносите %s <b>%d</b> урона (опыт +%d)</p>',
            $source,
            BattleLogTranslator::contentName($locMonster->monster),
            $damage,
            $exp,
        ));
    }

    /**
     * Пассивка «Второе дыхание»: один раз за бой, когда HP опускается ниже 20% (но игрок жив),
     * лечит % от максимального HP. Факт срабатывания хранится в battles.boss_metadata (общий json боя).
     */
    public function trySecondWind(Player $player, Battle $battle, AttackResultDTO $result): void
    {
        if ($player->hp_now <= 0) {
            return;
        }

        $hpMax = $this->statService->resolve($player)->getHpMax();
        if ($hpMax <= 0 || $player->hp_now >= $hpMax * 0.2) {
            return;
        }

        $runePassives = $this->runePassiveService->resolve($player);
        $percent = $this->runePassiveService->totalValue($runePassives, CombatPassiveType::SECOND_WIND);
        if ($percent <= 0) {
            return;
        }

        $metadata = $battle->boss_metadata ?? [];
        $used = $metadata['second_wind_used'] ?? [];
        if (in_array((int) $player->id, $used, true)) {
            return;
        }
        $metadata['second_wind_used'] = [...$used, (int) $player->id];
        $battle->boss_metadata = $metadata;
        $battle->save();

        $before = $player->hp_now;
        $player->hp_now = min($hpMax, $player->hp_now + max(1, (int) round($hpMax * $percent / 100)));

        $result->log(BattleLogTranslator::format(
            '<p><b class="color-buff">💨 %s: второе дыхание! Вы восстанавливаете %d HP.</b></p>',
            $this->passiveSourceName($runePassives, CombatPassiveType::SECOND_WIND, null),
            $player->hp_now - $before,
        ));
    }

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
    private function applyOffensiveRunePassives(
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
            $result->log($this->hitLog($second, $locMonster, miss: true));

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

        $result->log($this->hitLog($second, $locMonster, damage: $damage, exp: $exp));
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
    private function applyMonsterReflectPassive(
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
    private function passiveSourceName(array $runePassives, CombatPassiveType $type, ?string $handSide): string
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
            $this->handleMonsterDeath($player, $secondMonster, $secondTarget, $result);
        }
    }

    /**
     * Ярость: пока HP игрока ниже 30% от эффективного максимума (с учётом
     * экипировки), урон этого хита увеличивается на суммарный % пассивки.
     */
    private function applyRageBonus(Player $player, int $damage, array $runePassives, int $effectiveHpMax): int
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

    public function handleMonsterDeath(Player $player, MonsterOnLocation $locationMonster, BattleDetail $attackedMonster, AttackResultDTO $result)
    {
        $this->killHandler->handle($player, $locationMonster, $attackedMonster, $result);
    }

    public function checkLevelUp(Player $player, AttackResultDTO $result)
    {
        $this->levelUpService->raiseFromExperience($player, static function (Player $leveledPlayer) use ($result): void {
            $result->logSide(BattleLogTranslator::format('<p class="msg-levelup">&#9650; Вы получили новый уровень <b>%s</b>!</p>', $leveledPlayer->lvl));
        });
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

    /**
     * Строка лога удара игрока: фраза по типу оружия (или заклинанию), случайный вариант.
     * Имена монстра/оружия/стрелы — в именительном падеже, переводятся для каждого зрителя.
     */
    private function hitLog(FightHitDTO $hit, MonsterOnLocation $locMonster, int $damage = 0, int $exp = 0, bool $miss = false): string
    {
        $phrases = $this->phraseBook ?? new BattlePhraseBook($this->random);
        $isMagic = $hit->getMagicSkill() !== null;
        $key = $phrases->weaponKey($hit->getSkill()?->id, $isMagic);

        $weaponTag = match (true) {
            $isMagic => BattleLogTranslator::contentName($hit->getMagicSkill()),
            $hit->getWeapon() !== null => BattleLogTranslator::contentName($hit->getWeapon()),
            default => $hit->getWeaponName(),
        };
        $ammo = $hit->getAmmo() !== null
            ? BattleLogTranslator::contentName($hit->getAmmo())
            : BattleLogTranslator::format('Стрела');

        return BattleLogTranslator::format(
            $miss ? $phrases->playerMiss($key) : $phrases->playerHit($key, $hit->isCritical()),
            $weaponTag,
            BattleLogTranslator::contentName($locMonster->monster),
            // Пометка стихии идёт сразу за числом урона: фразы заканчиваются на «</p>», дописать после нельзя.
            $miss ? $damage : $damage.ElementalHitText::for($hit),
            $exp,
            $ammo,
        );
    }
}
