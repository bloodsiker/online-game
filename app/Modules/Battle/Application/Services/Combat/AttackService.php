<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\MonsterLootService;
use App\Modules\Battle\Application\Services\TrainingDummyService;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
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
        private OffensiveRunePassives $runePassives,
        private PlayerHitLog $hitText,
        private MonsterLootService $monsterLootService = new MonsterLootService,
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
                $result->log($this->hitText->line($hit, $locMonster, miss: true));
                $result->log(BattleLogTranslator::format('<p class="color-debuff">🌫️ Пепел застилает глаза — вы промахнулись!</p>'));

                continue;
            }

            if ($hit->isDodge()) {
                $this->trackDummyMiss($locMonster, $battle, $player);
                $result->log($this->hitText->line($hit, $locMonster, miss: true));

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

            $damage = $this->runePassives->applyRageBonus($player, $hit->getDamage(), $runePassives, $effectiveHpMax);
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
            $this->runePassives->applyMonsterReflectPassive($locMonster->monster, $player, $damage, $result);

            $hit->getMagicSkill() !== null
                ? $this->playerSkillService->gainSpellExperience($player, $hit->getMagicSkill())
                : $this->playerSkillService->gainExperienceSkill($player, $hit->getSkill(), $hit->getWeapon());

            $result->log($this->hitText->line($hit, $locMonster, damage: $damage, exp: $exp));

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

            $this->runePassives->applyOffensiveRunePassives($player, $locMonster, $battle, $damage, $hit, $isBoss, $runePassives, $xpMultiplier, $effectiveHpMax, $result);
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

        $source = $this->runePassives->passiveSourceName($runePassives, CombatPassiveType::COUNTER_ATTACK, null);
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
        $this->runePassives->applyMonsterReflectPassive($locMonster->monster, $player, $damage, $result);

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
            $this->runePassives->passiveSourceName($runePassives, CombatPassiveType::SECOND_WIND, null),
            $player->hp_now - $before,
        ));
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
}
