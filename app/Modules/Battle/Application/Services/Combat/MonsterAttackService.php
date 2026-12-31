<?php

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\DTOs\FightHitDTO;
use App\Modules\Battle\Application\Services\BattleLogTranslator;
use App\Modules\Battle\Application\Services\BattlePhraseBook;
use App\Modules\Battle\Application\Services\Combat\Boss\BossPhaseService;
use App\Modules\Battle\Application\Services\ElementalHitText;
use App\Modules\Battle\Application\Services\MonsterLootService;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Monster\Domain\Enums\MonsterAttackType;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Player\Application\Services\PlayerRunePassiveService;
use App\Modules\Player\Application\Services\PlayerSkillService;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Domain\DTO\StatSheet;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;
use App\Modules\Reputation\Application\Services\CityGuardPerksService;

readonly class MonsterAttackService
{
    private PlayerHitDefenses $defenses;

    public function __construct(
        private HitCalculator $hitCalc,
        private MagicHitCalculator $magicHitCalc,
        private BossPhaseService $bossPhaseService,
        private BattleEffectService $effectService,
        private MonsterOnHitEffectService $onHitEffectService,
        private PlayerStatService $statService,
        private PlayerRunePassiveService $runePassiveService,
        private RandomizerInterface $random,
        private PlayerSkillService $playerSkillService,
        private MonsterLootService $monsterLootService = new MonsterLootService,
        private ?BattlePhraseBook $phraseBook = null,
        private CityGuardPerksService $guardPerks = new CityGuardPerksService,
        ?PlayerHitDefenses $hitDefenses = null,
    ) {
        $this->defenses = $hitDefenses ?? new PlayerHitDefenses(
            monsterLootService: $this->monsterLootService,
            random: $this->random,
            runePassiveService: $this->runePassiveService,
            playerSkillService: $this->playerSkillService,
            guardPerks: $this->guardPerks,
        );
    }

    /**
     * Тренировочное чучело «атакует» с нулевым уроном: игрок может увернуться (это идёт в статистику),
     * но здоровье не страдает, эффекты и контратака не применяются. Возвращает true при уклонении.
     */
    public function executeTrainingDummy(Player $player, MonsterOnLocation $locationMonster, AttackResultDTO $result): bool
    {
        $monster = $locationMonster->monster;
        $hit = $this->hitCalc->hit($monster, $this->statService->resolve($player), 0, 0);

        if ($hit->isDodge()) {
            $result->log(BattleLogTranslator::format(
                $this->phrases()->monsterMiss($monster->attack_style),
                BattleLogTranslator::contentName($monster),
            ));

            return true;
        }

        $result->log(BattleLogTranslator::format(
            '<p>%s задевает вас, но не причиняет вреда.</p>',
            BattleLogTranslator::contentName($monster),
        ));

        return false;
    }

    public function execute(Player $player, MonsterOnLocation $locationMonster, AttackResultDTO $result): void
    {
        // Защита считается по итоговым статам (шмот/баффы), а не по сырой модели
        $sheet = $this->statService->resolve($player);
        $monster = $locationMonster->monster;
        $isMagic = $monster->usesMagicAttack();
        $hit = $this->resolveHit($monster, $sheet, $monster->min_dmg, $monster->max_dmg, $isMagic, canDodge: ! $this->isUnderControl($player));

        if (! $isMagic && $hit->isDodge()) {
            $result->markPlayerDodged();
            $result->log(BattleLogTranslator::format(
                $this->phrases()->monsterMiss($monster->attack_style),
                BattleLogTranslator::contentName($monster),
            ));

            return;
        }

        if (! $isMagic) {
            $this->defenses->applyDefensiveRunePassives($player, $hit, $locationMonster, $result);
        }

        $this->defenses->applyGuardBlessing($player, $hit);
        $barrierText = $isMagic ? '' : $this->defenses->applyManaBarrier($player, $sheet, $hit);
        $player->hp_now = max(0, $player->hp_now - $hit->getDamage());

        $msg = $isMagic
            ? BattleLogTranslator::format('<p>%s использует магическую атаку! <br>Повреждения: <b class="color-magic">%s</b></p>', BattleLogTranslator::contentName($monster), $hit->getDamage().ElementalHitText::for($hit))
            : BattleLogTranslator::format(
                $this->phrases()->monsterHit($monster->attack_style, $hit->isCritical()),
                BattleLogTranslator::contentName($monster),
                $hit->getDamage(),
                $this->defenses->armorAbsorbedText($hit).ElementalHitText::for($hit).$barrierText,
            );

        $result->log($msg);

        if (! $isMagic) {
            $this->defenses->applyShieldBlockReflect($player, $hit, $locationMonster, $result);
        }

        $this->defenses->applyPassive($monster, $locationMonster, $hit, $result);

        $this->onHitEffectService->apply($player, $monster, $hit, $result, $sheet->getHpMax());
    }

    /**
     * Атака боса з урахуванням фаз, модифікаторів і спеціальних скілів
     */
    public function executeBossAttack(
        Player $player,
        MonsterOnLocation $locationMonster,
        Battle $battle,
        AttackResultDTO $result
    ): void {
        $monster = $locationMonster->monster;

        // Отримуємо модифіковані характеристики з boss_metadata
        $modifiedAttack = $this->bossPhaseService->getModifiedStat($battle, 'attack');
        $modifiedMinDmg = $this->bossPhaseService->getModifiedStat($battle, 'min_dmg');
        $modifiedMaxDmg = $this->bossPhaseService->getModifiedStat($battle, 'max_dmg');

        // Якщо модифікацій немає - використовуємо базові значення
        $minDmg = $modifiedMinDmg ?? $monster->min_dmg;
        $maxDmg = $modifiedMaxDmg ?? $monster->max_dmg;

        // Отримуємо додаткові модифікатори з механік (наприклад, Enrage)
        $metadata = $battle->boss_metadata ?? [];
        $mechanicModifier = $metadata['attack_modifier'] ?? 0;

        if ($mechanicModifier > 0) {
            $minDmg += (int) (($minDmg * $mechanicModifier) / 100);
            $maxDmg += (int) (($maxDmg * $mechanicModifier) / 100);
        }

        // Отримуємо активні скіли з boss_metadata
        $availableSkills = $this->bossPhaseService->getPhaseSkills($battle);

        // З певною ймовірністю використовуємо спеціальний скіл
        $useSpecialSkill = ! empty($availableSkills) && random_int(1, 100) <= 35;

        // Розраховуємо загальний модифікатор для виводу
        $phaseModifiers = $this->bossPhaseService->getPhaseModifiers($battle);
        $totalModifier = ($phaseModifiers['attack'] ?? 0) + $mechanicModifier;

        $sheet = $this->statService->resolve($player);

        if ($useSpecialSkill) {
            $this->executeBossSpecialSkill(
                $player,
                $sheet,
                $locationMonster,
                $battle,
                $availableSkills,
                $minDmg,
                $maxDmg,
                $totalModifier,
                $result
            );
        } else {
            $this->executeBossNormalAttack(
                $player,
                $sheet,
                $locationMonster,
                $minDmg,
                $maxDmg,
                $totalModifier,
                $result
            );
        }
    }

    private function executeBossNormalAttack(
        Player $player,
        StatSheet $sheet,
        MonsterOnLocation $locationMonster,
        int $minDmg,
        int $maxDmg,
        int $totalModifier,
        AttackResultDTO $result
    ): void {
        $monster = $locationMonster->monster;

        $isMagic = $monster->usesMagicAttack();
        $hit = $this->resolveHit($monster, $sheet, $minDmg, $maxDmg, $isMagic, canDodge: ! $this->isUnderControl($player));

        if (! $isMagic && $hit->isDodge()) {
            $result->markPlayerDodged();
            $result->log(BattleLogTranslator::format(
                $this->phrases()->monsterMiss($monster->attack_style),
                '<b class="color-boss">'.BattleLogTranslator::contentName($monster).'</b>',
            ));

            return;
        }

        if (! $isMagic) {
            $this->defenses->applyDefensiveRunePassives($player, $hit, $locationMonster, $result);
        }

        $this->defenses->applyGuardBlessing($player, $hit);
        $barrierText = $isMagic ? '' : $this->defenses->applyManaBarrier($player, $sheet, $hit);
        $player->hp_now = max(0, $player->hp_now - $hit->getDamage());

        $modifierText = $totalModifier > 0
            ? BattleLogTranslator::format(' <span class="color-enrage">(урон +%d%%)</span>', $totalModifier)
            : '';

        $msg = $isMagic
            ? BattleLogTranslator::format(
                '<p><b class="color-boss">%s</b> использует магическую атаку%s! <br>Повреждения: <b class="color-magic">%s</b></p>',
                BattleLogTranslator::contentName($monster),
                $modifierText,
                $hit->getDamage(),
            )
            : BattleLogTranslator::format(
                $this->phrases()->monsterHit($monster->attack_style, $hit->isCritical()),
                '<b class="color-boss">'.BattleLogTranslator::contentName($monster).'</b>',
                $hit->getDamage(),
                $this->defenses->armorAbsorbedText($hit).ElementalHitText::for($hit).$barrierText.$modifierText,
            );

        $result->log($msg);

        if (! $isMagic) {
            $this->defenses->applyShieldBlockReflect($player, $hit, $locationMonster, $result);
        }

        $this->defenses->applyPassive($monster, $locationMonster, $hit, $result);

        $this->onHitEffectService->apply($player, $monster, $hit, $result, $sheet->getHpMax());
    }

    private function executeBossSpecialSkill(
        Player $player,
        StatSheet $sheet,
        MonsterOnLocation $locationMonster,
        Battle $battle,
        array $availableSkills,
        int $minDmg,
        int $maxDmg,
        int $totalModifier,
        AttackResultDTO $result
    ): void {
        $monster = $locationMonster->monster;
        $randomSkill = $availableSkills[array_rand($availableSkills)];

        $skill = $monster->skills()
            ->where('skill_code', $randomSkill)
            ->first();

        if (! $skill) {
            $this->executeBossNormalAttack(
                $player,
                $sheet,
                $locationMonster,
                $minDmg,
                $maxDmg,
                $totalModifier,
                $result
            );

            return;
        }

        $damageMultiplier = $skill->parameters['damage_multiplier'] ?? 1.0;
        $skillMinDmg = (int) ($minDmg * $damageMultiplier);
        $skillMaxDmg = (int) ($maxDmg * $damageMultiplier);

        $attackType = MonsterAttackType::tryFrom((string) ($skill->parameters['damage_type'] ?? $monster->attack_type?->value))
            ?? MonsterAttackType::PHYSICAL;
        $isMagic = $attackType->isMagic();
        $powerCoefficient = (float) ($skill->parameters['magic_power_coefficient'] ?? $monster->magic_power_coefficient);
        $hit = $this->resolveHit($monster, $sheet, $skillMinDmg, $skillMaxDmg, $isMagic, $powerCoefficient, ! $this->isUnderControl($player));

        if (! $isMagic && $hit->isDodge()) {
            $result->markPlayerDodged();
            $result->log(BattleLogTranslator::format(
                '<p><b class="color-boss">%s</b> использует <b>%s</b>, но вы <b class="color-green">увернулись</b>!</p>',
                BattleLogTranslator::contentName($monster),
                $skill->skill_name ?? $randomSkill
            ));

            return;
        }

        if (! $isMagic) {
            $this->defenses->applyDefensiveRunePassives($player, $hit, $locationMonster, $result);
        }

        $this->defenses->applyGuardBlessing($player, $hit);
        $barrierText = $isMagic ? '' : $this->defenses->applyManaBarrier($player, $sheet, $hit);
        $player->hp_now = max(0, $player->hp_now - $hit->getDamage());

        $skillEmoji = $this->getSkillEmoji($randomSkill);

        $msg = $isMagic
            ? BattleLogTranslator::format(
                '<p><b class="color-boss">%s</b> использует <b class="color-skill">%s %s</b>! <b class="color-magic">Магический урон: %s</b> (x%.1f)</p>',
                BattleLogTranslator::contentName($monster),
                $skillEmoji,
                $skill->skill_name ?? $randomSkill,
                $hit->getDamage(),
                $damageMultiplier,
            )
            : ($hit->isCritical()
            ? BattleLogTranslator::format(
                '<p><b class="color-boss">%s</b> использует <b class="color-skill">%s %s</b>! <b class="color-red">⚡ Критический удар!</b> <br>Повреждения: <b class="color-damage">%s</b> (x%.1f)%s</p>',
                BattleLogTranslator::contentName($monster),
                $skillEmoji,
                $skill->skill_name ?? $randomSkill,
                $hit->getDamage(),
                $damageMultiplier,
                $this->defenses->armorAbsorbedText($hit).ElementalHitText::for($hit).$barrierText,
            )
            : BattleLogTranslator::format(
                '<p><b class="color-boss">%s</b> использует <b class="color-skill">%s %s</b>! <br>Повреждения: <b>%s</b> (x%.1f)%s</p>',
                BattleLogTranslator::contentName($monster),
                $skillEmoji,
                $skill->skill_name ?? $randomSkill,
                $hit->getDamage(),
                $damageMultiplier,
                $this->defenses->armorAbsorbedText($hit).ElementalHitText::for($hit).$barrierText,
            ));

        $result->log($msg);

        if (! $isMagic) {
            $this->defenses->applyShieldBlockReflect($player, $hit, $locationMonster, $result);
        }

        $this->defenses->applyPassive($monster, $locationMonster, $hit, $result);

        $this->onHitEffectService->apply($player, $monster, $hit, $result, $sheet->getHpMax());

        if (isset($skill->parameters['effects'])) {
            $this->applySkillEffects($player, $battle, $skill->parameters['effects'], BattleLogTranslator::contentName($monster), $result);
        }
    }

    /**
     * Магическая атака моба использует ту же формулу, что и заклинания игрока:
     * базовый диапазон + magic_attack × coefficient, затем magic_resistance
     * цели. Для неё не применяются уворот, крит и блок щитом.
     */
    /** Игрок под контролем (оглушение или паралич) не может уворачиваться от атак монстров. */
    private function isUnderControl(Player $player): bool
    {
        return PlayerActiveEffect::query()
            ->where('player_id', $player->id)
            ->whereIn('type', array_map(
                static fn (ActiveEffectType $type): string => $type->value,
                array_filter(ActiveEffectType::cases(), static fn (ActiveEffectType $type): bool => $type->isControl()),
            ))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    private function resolveHit(
        Monster $monster,
        StatSheet $target,
        float|int $minDamage,
        float|int $maxDamage,
        bool $isMagic,
        ?float $powerCoefficient = null,
        bool $canDodge = true,
    ): FightHitDTO {
        if ($isMagic) {
            return $this->magicHitCalc->hit(
                $monster,
                $target,
                (int) round($minDamage),
                (int) round($maxDamage),
                $powerCoefficient ?? (float) $monster->magic_power_coefficient,
            );
        }

        return $this->hitCalc->hit($monster, $target, (int) round($minDamage), (int) round($maxDamage), canDodge: $canDodge);
    }

    private function getSkillEmoji(string $skillCode): string
    {
        return match ($skillCode) {
            'fire_breath' => '🔥',
            'ice_breath' => '❄️',
            'lightning_strike' => '⚡',
            'tail_swipe' => '💨',
            'wing_storm' => '🌪️',
            'earth_slam' => '💥',
            'poison_spit' => '☠️',
            'shadow_strike' => '🌑',
            'holy_smite' => '✨',
            'claw_attack' => '🗡️',
            'bite' => '🦷',
            'roar' => '📢',
            default => '⚔️'
        };
    }

    private function applySkillEffects(
        Player $player,
        Battle $battle,
        array $effects,
        string $monsterName,
        AttackResultDTO $result
    ): void {
        foreach ($effects as $effect) {
            $type = ActiveEffectType::tryFrom($effect['type'] ?? '');
            $chance = $effect['chance'] ?? 100;
            $durationOrTicks = (int) ($effect['duration'] ?? $effect['stacks'] ?? 2);
            $value = (float) ($effect['value'] ?? 0);

            if ($type === null || random_int(1, 100) > $chance) {
                continue;
            }

            $this->effectService->applyCustomEffectToPlayer(
                $type,
                $value,
                $durationOrTicks,
                $player,
                $battle,
                $result
            );
        }
    }

    private function phrases(): BattlePhraseBook
    {
        return $this->phraseBook ?? new BattlePhraseBook($this->random);
    }
}
