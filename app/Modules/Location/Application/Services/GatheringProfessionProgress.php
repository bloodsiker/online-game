<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Services;

use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerSkill;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use App\Modules\Skill\Infrastructure\Persistence\Models\SkillLevelRequirement;
use Illuminate\Support\Facades\DB;

/** Мирные профессии добычи: уровень, опыт и счётчик собранного по каждому ресурсу. */
final class GatheringProfessionProgress
{
    private const PROFESSION_NAMES = ['Травник', 'Рыбак', 'Геолог', 'Лесоруб'];

    /** Навык профессии игрока; при первом обращении создаётся с 1 уровнем. */
    public function ensure(Player $player, Skill $skill): PlayerSkill
    {
        $requirement = SkillLevelRequirement::query()
            ->where('skill_id', $skill->id)
            ->where('lvl', 1)
            ->first();

        return PlayerSkill::query()->firstOrCreate(
            ['player_id' => $player->id, 'skill_id' => $skill->id],
            [
                'lvl' => 1,
                'exp' => 0,
                'exp_up' => $requirement?->exp_required ?? 100,
                'exp_diff' => $requirement?->exp_diff ?? 100,
            ],
        );
    }

    /**
     * Навыки игрока по нескольким профессиям сразу: один запрос вместо двух на каждую.
     *
     * @param  iterable<Skill>  $skills
     * @return array<int, PlayerSkill> ключ — skill_id
     */
    public function ensureMany(Player $player, iterable $skills): array
    {
        $bySkill = [];
        foreach ($skills as $skill) {
            $bySkill[(int) $skill->id] = $skill;
        }
        if ($bySkill === []) {
            return [];
        }

        $playerSkills = PlayerSkill::query()
            ->where('player_id', $player->id)
            ->whereIn('skill_id', array_keys($bySkill))
            ->get()
            ->keyBy('skill_id')
            ->all();
        foreach ($bySkill as $skillId => $skill) {
            $playerSkills[$skillId] ??= $this->ensure($player, $skill);
        }

        return $playerSkills;
    }

    /** @return array{id: int, name: string, level: int, experience: int, levelExperience: int, levelExperienceRequired: int} */
    public function award(Player $player, Skill $skill, int $amount): array
    {
        $playerSkill = PlayerSkill::query()
            ->where('player_id', $player->id)
            ->where('skill_id', $skill->id)
            ->lockForUpdate()
            ->first() ?? $this->ensure($player, $skill);

        $playerSkill->exp += max(1, $amount);
        while ($playerSkill->exp >= $playerSkill->exp_up) {
            $nextLevel = $playerSkill->lvl + 1;
            $requirement = SkillLevelRequirement::query()
                ->where('skill_id', $skill->id)
                ->where('lvl', $nextLevel)
                ->first();

            if ($requirement === null) {
                break;
            }

            $playerSkill->lvl = $nextLevel;
            $playerSkill->exp_up = $requirement->exp_required;
            $playerSkill->exp_diff = $requirement->exp_diff;
        }
        $playerSkill->save();

        return $this->state($playerSkill);
    }

    /**
     * Копится по каждому ресурсу отдельно (не агрегированно по профессии) для отображения на
     * /character/professions — не сбрасывается и не связано с уровнем/опытом навыка.
     */
    public function incrementGathered(Player $player, int $shareItemId, int $count): void
    {
        DB::table('player_gathering_stats')->upsert(
            [[
                'player_id' => $player->id,
                'share_item_id' => $shareItemId,
                'total_gathered' => $count,
                'created_at' => now(),
                'updated_at' => now(),
            ]],
            ['player_id', 'share_item_id'],
            ['total_gathered' => DB::raw('total_gathered + '.$count), 'updated_at' => now()],
        );
    }

    /** @return list<array{id: int, name: string, level: int, experience: int, levelExperience: int, levelExperienceRequired: int}> */
    public function states(Player $player): array
    {
        $skills = Skill::query()
            ->where('type', 'peaceful')
            ->whereIn('name->ru', self::PROFESSION_NAMES)
            ->get()
            ->sortBy(fn (Skill $skill): int => array_search($skill->getTranslation('name', 'ru'), self::PROFESSION_NAMES, true))
            ->values();
        // Состояние опрашивается часто: профессии игрока одним запросом, а не по 3 запроса на каждую.
        $playerSkills = PlayerSkill::query()
            ->where('player_id', $player->id)
            ->whereIn('skill_id', $skills->modelKeys())
            ->get()
            ->keyBy('skill_id');

        return $skills
            ->map(function (Skill $skill) use ($player, $playerSkills): array {
                $playerSkill = $playerSkills->get($skill->id) ?? $this->ensure($player, $skill);

                return $this->state($playerSkill->setRelation('skill', $skill));
            })
            ->all();
    }

    /** @return array{id: int, name: string, level: int, experience: int, levelExperience: int, levelExperienceRequired: int} */
    private function state(PlayerSkill $playerSkill): array
    {
        $playerSkill->loadMissing('skill');
        $levelStart = max(0, $playerSkill->exp_up - $playerSkill->exp_diff);

        return [
            'id' => (int) $playerSkill->skill_id,
            'name' => (string) $playerSkill->skill->name,
            'level' => (int) $playerSkill->lvl,
            'experience' => (int) $playerSkill->exp,
            'levelExperience' => max(0, (int) $playerSkill->exp - $levelStart),
            'levelExperienceRequired' => max(1, (int) $playerSkill->exp_diff),
        ];
    }
}
