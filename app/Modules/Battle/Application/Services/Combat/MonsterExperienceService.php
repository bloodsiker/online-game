<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services\Combat;

use App\Modules\Clan\Domain\Services\ClanExperienceService;
use App\Modules\Effect\Application\Services\EffectBonusService;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Player\Application\Services\ExperienceService;
use App\Modules\Player\Application\Services\PlayerLevelUpService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;

/**
 * Опыт игрока за урон по монстру: пропорционален доле нанесённого урона от HP монстра.
 * Общий для ударов/заклинаний (AttackService) и тиков DoT (BattleEffectService).
 */
class MonsterExperienceService
{
    public function __construct(
        private readonly ExperienceService $experienceService,
        private readonly ClanExperienceService $clanExperienceService,
        private readonly EffectBonusService $effectBonusService,
        private readonly PlayerLevelUpService $levelUpService,
    ) {}

    public function calculate(Player $player, Monster $monster, int $damage, int $monsterMaxHp, float $xpMultiplier = 1.0): int
    {
        if ($monster->isTrainingDummy()) {
            return 0;
        }

        $takeExp = ($damage * $monster->exp) / $monsterMaxHp;

        $levelDifference = $player->lvl - $monster->lvl;
        // Бонус за монстров выше уровня ограничен (было ×2): иначе игроки качаются на монстрах на 10–20 уровней выше.
        $levelMultiplier = min(1.25, max(0.01, 1 - 0.05 * $levelDifference));

        // «Охотничий эликсир»: +% опыта только с монстров.
        $hunterBonus = $this->effectBonusService->percent((int) $player->id, EffectBonusService::MONSTER_EXPERIENCE);
        $baseExperience = (int) round(max(1, $takeExp * $levelMultiplier * $xpMultiplier * (1 + $hunterBonus / 100)));

        return $this->experienceService->calculateGain($player, $baseExperience);
    }

    public function award(Player $player, Monster $monster, int $experience): void
    {
        if ($monster->isTrainingDummy()) {
            return;
        }

        $player->exp += $experience;
        $this->clanExperienceService->awardForMonsterExperience($player, $monster, $experience);
    }

    /**
     * Опыт за тик DoT: считает и начисляет $source, возвращает начисленное.
     * Если $source — не игрок, чей раунд сейчас идёт ($actor), или $persist, опыт и уровень сохраняются здесь же.
     */
    public function awardForDot(
        Player $source,
        Player $actor,
        Monster $monster,
        int $damage,
        int $monsterMaxHp,
        float $xpMultiplier = 1.0,
        bool $persist = false,
    ): int {
        if ($damage <= 0 || $monster->isTrainingDummy()) {
            return 0;
        }

        $exp = $this->calculate($source, $monster, $damage, $monsterMaxHp, $xpMultiplier);
        $this->award($source, $monster, $exp);

        // $persist — фоновый тик: раунда игрока нет, сохранять опыт и уровень некому, кроме нас.
        if ($persist || $source->id !== $actor->id) {
            $this->levelUpService->raiseFromExperience($source, static function (): void {});
            $source->save();
        }

        return $exp;
    }
}
