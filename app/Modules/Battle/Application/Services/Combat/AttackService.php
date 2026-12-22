<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\BattlePhraseBook;
use App\Modules\Battle\Application\Services\Combat\Boss\BossShieldService;
use App\Modules\Battle\Application\Services\Combat\Boss\BossSummonBarrierService;
use App\Modules\Battle\Application\Services\DropService;
use App\Modules\Battle\Application\Services\ElementalHitText;
use App\Modules\Battle\Application\Services\MonsterLootService;
use App\Modules\Battle\Application\Services\PartyBossQuestCredit;
use App\Modules\Battle\Application\Services\TrainingDummyService;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Battle\Domain\Enums\BattleDetailStatus;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Clan\Domain\Services\ClanExperienceService;
use App\Modules\Dungeon\Application\Services\DungeonStageService;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Effect\Infrastructure\Persistence\Models\Effect;
use App\Modules\Event\Application\Appearances\AppearanceService;
use App\Modules\Event\Domain\Services\EventActivityProgressService;
use App\Modules\Event\Domain\Services\WorldEventKillService;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterActiveEffect;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Domain\Services\ExperienceService;
use App\Modules\Player\Domain\Services\PlayerLevelUpService;
use App\Modules\Player\Domain\Services\PlayerRestrictionService;
use App\Modules\Player\Domain\Services\PlayerRunePassiveService;
use App\Modules\Player\Domain\Services\PlayerSkillService;
use App\Modules\Player\Domain\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Quest\Domain\Services\QuestProgressService;
use App\Modules\Reputation\Domain\Enums\DivineFavorType;
use App\Modules\Reputation\Domain\Services\CityGuardPerksService;
use App\Modules\Reputation\Domain\Services\DivineFavorService;
use App\Modules\Reputation\Infrastructure\Persistence\Models\Reputation;
use App\Modules\Share\Domain\Enums\CombatPassiveType;
use Illuminate\Support\Facades\Storage;

readonly class AttackService
{
    public function __construct(
        private AttackStrategyResolver $resolver,
        private QuestProgressService $questService,
        private EventActivityProgressService $eventActivityProgressService,
        private WorldEventKillService $worldEventKillService,
        private ExperienceService $experienceService,
        private ClanExperienceService $clanExperienceService,
        private PlayerSkillService $playerSkillService,
        private DropService $dropService,
        private BossShieldService $shieldService,
        private BattleEffectService $effectService,
        private PlayerRunePassiveService $runePassiveService,
        private PlayerStatService $statService,
        private RandomizerInterface $random,
        private DivineFavorService $divineFavorService,
        private DungeonStageService $dungeonStageService,
        private ChatService $chatService,
        private PlayerLevelUpService $levelUpService,
        private HitCalculator $hitCalc,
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
        $divineFavors = $this->divineFavorService->resolve($player);
        $effectiveHpMax = $this->statService->resolve($player)->getHpMax();
        // Ослепление (например, Пепельная буря): удар и заклинание могут уйти в пустоту.
        $blindMissChance = app(PlayerRestrictionService::class)->blindMissChance($player);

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
                $passed = $this->applyBossDefenses($battle, $locMonster, $player, $hit, $damage, $result);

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
                        app(SpellDotCalculator::class)->tickValue(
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
            $this->applyDivineFavors($player, $locMonster, $battle, $divineFavors, $effectiveHpMax, $result);
        }

        return $result;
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
    private function applyDivineFavors(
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
            $damage = $this->applyBossDefenses($battle, $locMonster, $player, $hit, $damage, $result) ?? 0;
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
     * Захист боса від одного удару гравця (бойові механіки з battle.boss_metadata), по черзі:
     * телепорт → імунітет → підвищення захисту → конвертація в лікування → щит → відбиття.
     * Повертає урон, що дійшов до HP боса (0 — заблоковано), або null — урон сконвертовано в лікування.
     */
    private function applyBossDefenses(
        Battle $battle,
        MonsterOnLocation $locMonster,
        Player $player,
        FightHitDTO $hit,
        int $damage,
        AttackResultDTO $result,
    ): ?int {
        // Телепортація - удар не долетає взагалі, ще до розрахунку імунітету/щита
        if ($this->checkTeleportDodge($battle, $locMonster, $result)) {
            return 0;
        }

        // Барьер призванных миньонов (Пепельные урны): пока они живы, босс неуязвим
        if (app(BossSummonBarrierService::class)->isActive($battle)) {
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-immunity">🕯️ %s окутан барьером призванных существ — урон не проходит! Уничтожьте их.</b></p>',
                BattleLogTranslator::contentName($locMonster->monster),
            ));

            return 0;
        }

        $damage = $this->checkImmunity($battle, $damage, $hit, $result);
        if ($damage <= 0) {
            return 0;
        }

        // Тимчасове підвищення захисту (BuffSelfMechanic)
        $damage = $this->applyDefenseBuff($battle, $damage, $result);
        if ($damage <= 0) {
            return 0;
        }

        // Конвертація урону в лікування (ПЕРЕД щитом!)
        if ($this->checkDamageToHeal($battle, $damage, $locMonster, $result)) {
            return null;
        }

        if ($this->shieldService->hasActiveShield($battle)) {
            $damage = $this->shieldService->damageShield($battle, $damage, $result);
            if ($damage <= 0) {
                return 0;
            }
        }

        $this->reflectDamage($battle, $damage, $player, $result);

        return $damage;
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
            $damage = $this->applyBossDefenses($battle, $locMonster, $player, $second, $damage, $result) ?? 0;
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

    /**
     * Проверка конвертации урона в лечение
     * Возвращает true, если урон был преобразован
     */
    private function checkDamageToHeal(
        Battle $battle,
        int $damage,
        MonsterOnLocation $locMonster,
        AttackResultDTO $result
    ): bool {
        $metadata = $battle->boss_metadata ?? [];
        $damageToHeal = $metadata['damage_to_heal'] ?? null;

        if (! $damageToHeal) {
            return false;
        }

        // Перевірка чи не закінчилася дія
        if ($damageToHeal['expires_at_turn'] < $battle->rounds) {
            unset($metadata['damage_to_heal']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            $result->log(BattleLogTranslator::format(
                '<p class="color-info">💉 Конвертация урона в лечение закончилась!</p>'
            ));

            return false;
        }

        // Розраховуємо кількість лікування
        $conversionPercent = $damageToHeal['conversion_percent'];
        $healAmount = (int) (($damage * $conversionPercent) / 100);

        // Застосовуємо обмеження максимального лікування за хіт
        if ($damageToHeal['max_heal_per_hit']) {
            $healAmount = min($healAmount, $damageToHeal['max_heal_per_hit']);
        }

        // Лікуємо боса
        $oldHp = $locMonster->hp_now;
        $maxHp = $locMonster->monster->hp;
        $locMonster->hp_now = min($maxHp, $locMonster->hp_now + $healAmount);
        $actualHeal = $locMonster->hp_now - $oldHp;

        // Оновлюємо статистику
        $damageToHeal['total_healed'] += $actualHeal;
        $damageToHeal['hits_converted']++;
        $metadata['damage_to_heal'] = $damageToHeal;
        $battle->boss_metadata = $metadata;
        $battle->save();

        // Логування
        if ($conversionPercent === 100) {
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-damage-to-heal">💉 Ваш урон (%d) превращено в лечение! Босс восстановил %d HP!</b></p>',
                $damage,
                $actualHeal
            ));
        } else {
            $convertedDamage = (int) (($damage * $conversionPercent) / 100);
            $normalDamage = $damage - $convertedDamage;

            $result->log(BattleLogTranslator::format(
                '<p><b class="color-damage-to-heal">💉 %d%% вашего урона (%d з %d) превращено в лечение! Босс восстановил %d HP!</b></p>',
                $conversionPercent,
                $convertedDamage,
                $damage,
                $actualHeal
            ));

            // Якщо конвертація неповна - повертаємо false щоб залишковий урон пройшов
            if ($conversionPercent < 100) {
                return false;
            }
        }

        return true;
    }

    /**
     * Перевірка імунітету боса
     */
    private function checkImmunity(
        Battle $battle,
        int $damage,
        FightHitDTO $hit,
        AttackResultDTO $result
    ): int {
        $metadata = $battle->boss_metadata ?? [];
        $immunity = $metadata['immunity'] ?? null;

        if (! $immunity) {
            return $damage;
        }

        if ($immunity['expires_at_turn'] < $battle->rounds) {
            unset($metadata['immunity']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            return $damage;
        }

        $immunityType = $immunity['type'];
        $attackType = $hit->getWeapon() ? 'physical' : 'magic';

        $isImmune = match ($immunityType) {
            'all' => true,
            'physical' => $attackType === 'physical',
            'magic' => $attackType === 'magic',
            default => false,
        };

        if ($isImmune) {
            $immunity['blocked_damage'] += $damage;
            $metadata['immunity'] = $immunity;
            $battle->boss_metadata = $metadata;
            $battle->save();

            $result->log(BattleLogTranslator::format(
                '<p><b class="color-immunity">✨ Босс иммунен к этому типу урона! (%d урон заблокирован)</b></p>',
                $damage
            ));

            return 0;
        }

        return $damage;
    }

    /**
     * Перевірка телепортації боса (TeleportMechanic) - поки діє, будь-який
     * удар гравця проходить мимо, ще до розрахунку урону/імунітету/щита.
     */
    private function checkTeleportDodge(
        Battle $battle,
        MonsterOnLocation $locMonster,
        AttackResultDTO $result
    ): bool {
        $metadata = $battle->boss_metadata ?? [];
        $teleport = $metadata['teleport_dodge'] ?? null;

        if (! $teleport) {
            return false;
        }

        if ($teleport['expires_at_turn'] < $battle->rounds) {
            unset($metadata['teleport_dodge']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            return false;
        }

        $result->log(BattleLogTranslator::format(
            '<p>Вы атакуете, но %s уже исчез в вихре — удар проходит мимо!</p>',
            BattleLogTranslator::contentName($locMonster->monster)
        ));

        return true;
    }

    /**
     * Тимчасовий захист боса (BuffSelfMechanic) - гасить % вхідного урону,
     * доки не закінчиться duration_turns.
     */
    private function applyDefenseBuff(
        Battle $battle,
        int $damage,
        AttackResultDTO $result
    ): int {
        $metadata = $battle->boss_metadata ?? [];
        $buff = $metadata['defense_buff'] ?? null;

        if (! $buff) {
            return $damage;
        }

        if ($buff['expires_at_turn'] < $battle->rounds) {
            unset($metadata['defense_buff']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            return $damage;
        }

        $reduced = (int) round($damage * (1 - $buff['percent'] / 100));
        $blocked = $damage - $reduced;

        if ($blocked > 0) {
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-buff">⬆️ Усиленная защита блокирует %d урона!</b></p>',
                $blocked
            ));
        }

        return max(0, $reduced);
    }

    /**
     * Відбиття урону назад гравцю
     */
    private function reflectDamage(
        Battle $battle,
        int $damage,
        Player $player,
        AttackResultDTO $result
    ): void {
        $metadata = $battle->boss_metadata ?? [];
        $reflect = $metadata['reflect_damage'] ?? null;

        if (! $reflect) {
            return;
        }

        if ($reflect['expires_at_turn'] < $battle->rounds) {
            unset($metadata['reflect_damage']);
            $battle->boss_metadata = $metadata;
            $battle->save();

            return;
        }

        $reflectedDamage = (int) (($damage * $reflect['percent']) / 100);
        $actualReflected = max(1, $reflectedDamage);

        $player->hp_now = max(0, $player->hp_now - $actualReflected);

        $reflect['total_reflected'] += $actualReflected;
        $metadata['reflect_damage'] = $reflect;
        $battle->boss_metadata = $metadata;
        $battle->save();

        $result->log(BattleLogTranslator::format(
            '<p><b class="color-reflect">🔁 %d%% урон отбит назад! Вы получили %d урона!</b></p>',
            $reflect['percent'],
            $actualReflected
        ));
    }

    public function handleMonsterDeath(Player $player, MonsterOnLocation $locationMonster, BattleDetail $attackedMonster, AttackResultDTO $result)
    {
        // Юзер потрібен свіжим (нагороди пишуть гроші), але без глобального
        // каскаду player+race — ці сутності в бою вже завантажені.
        $player->loadMissing(['user' => static fn ($query) => $query->without('player')->with(['clanMembership.clan', 'profile'])]);

        $locationMonster->active = 0;
        $locationMonster->save();

        $attackedMonster->status = 0;
        $attackedMonster->save();

        app(AppearanceService::class)->killed($locationMonster, (int) $attackedMonster->battle_id);

        if ($locationMonster->monster->isBoss() && $locationMonster->appearance_run_id === null) {
            $locationMonster->monster->scheduleRespawn();

            if (! $locationMonster->monster->mute_defeat_announcement) {
                // 10 вариантов объявления (chat.world_boss_defeated, _2 … _10); ключ сохраняется в сообщении,
                // поэтому все видят один и тот же вариант, каждый на своём языке.
                $variant = $this->random->between(1, 10);
                // Для героини — женские формы (chat.world_boss_defeated_f, _f_2 … _f_10).
                $prefix = $player->user->profile?->sex === 'female' ? 'chat.world_boss_defeated_f' : 'chat.world_boss_defeated';
                $announcement = new LocalizedChatMessage($variant === 1 ? $prefix : $prefix.'_'.$variant, [
                    'member' => $this->bossDefeatMemberLabel($player),
                    'boss' => new LocalizedChatMessage('chat.boss_link', [
                        'url' => route('info.monster.catalog', ['id' => (int) $locationMonster->monster_id]),
                        'name' => LocalizedChatMessage::contentName($locationMonster->monster),
                    ]),
                ]);
                $this->chatService->sendWorldBossDefeated(new LocalizedChatMessage('chat.world_boss_defeated_with_log', [
                    'announcement' => $announcement,
                    'url' => route('fight.log', ['id' => (int) $attackedMonster->battle_id], absolute: false),
                ]));
            }
        }

        MonsterActiveEffect::where('location_monster_id', $locationMonster->id)->delete();

        $this->dropService->dropMoney($player->user, $locationMonster, $result, (int) $attackedMonster->battle_id);
        $isBoss = $locationMonster->monster->isBoss();
        $questMessages = $this->questService->progressKillAndCollect($player, $locationMonster, includeClanKills: ! $isBoss);
        if ($isBoss) {
            array_push($questMessages, ...app(PartyBossQuestCredit::class)->award(
                $player->user,
                $locationMonster,
                (int) $attackedMonster->battle_id,
            ));
        }
        foreach ($questMessages as $message) {
            $result->logSide($message);
        }
        $this->eventActivityProgressService->progressKill($player, $locationMonster);
        $eventProgress = $this->worldEventKillService->progressKill($player, $locationMonster);
        if ($eventProgress?->allowed) {
            $nextStageMessage = $eventProgress->stageAdvanced
                ? BattleLogTranslator::format(' Начался следующий этап: <b>«%s»</b>.', e($eventProgress->nextStageTitle ?? ''))
                : '';
            $result->logSide(BattleLogTranslator::format(
                '<p class="message-event"><b>Событие:</b> +%d влияния. Ваш прогресс: %d/%d.%s</p>',
                $eventProgress->influenceAwarded,
                $eventProgress->playerProgress,
                $eventProgress->playerLimit,
                $nextStageMessage,
            ));
        }

        $stageMessage = $this->dungeonStageService->handleMonsterKilled($locationMonster);
        if ($stageMessage !== null) {
            $result->logSide(sprintf('<p><b>%s</b></p>', e($stageMessage)));
        }
    }

    /** Ник + уровень + значок клана + иконка инфо - как в PlayerTradeService::memberLabel() */
    private function bossDefeatMemberLabel(Player $player): LocalizedChatMessage
    {
        $user = $player->user;
        $clan = $user->clanMembership?->clan;

        return new LocalizedChatMessage('chat.boss_defeat_member', [
            'name' => $user->name,
            'level' => $player->lvl,
            'user_id' => (int) $user->id,
            'icon' => asset('main/images/player_info.gif'),
            'clan_icon' => $clan?->icon
                ? new LocalizedChatMessage('chat.clan_icon', ['url' => Storage::disk('public')->url($clan->icon)])
                : '',
        ]);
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
            app(TrainingDummyService::class)->recordHit($battle, $player, $damage, $critical);
        }
    }

    private function trackDummyMiss(MonsterOnLocation $locMonster, Battle $battle, Player $player): void
    {
        if ($locMonster->monster->isTrainingDummy()) {
            app(TrainingDummyService::class)->recordMiss($battle, $player);
        }
    }

    private function calculateExperience(Player $player, Monster $monster, int $damage, int $monsterMaxHp, float $xpMultiplier = 1.0): int
    {
        return app(MonsterExperienceService::class)->calculate($player, $monster, $damage, $monsterMaxHp, $xpMultiplier);
    }

    private function awardMonsterExperience(Player $player, Monster $monster, int $experience): void
    {
        app(MonsterExperienceService::class)->award($player, $monster, $experience);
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
