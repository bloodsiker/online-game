<?php

declare(strict_types=1);

namespace App\Modules\Player\Application\Services;

use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkill;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerSkill;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use App\Modules\Skill\Infrastructure\Persistence\Models\SkillLevelRequirement;
use Illuminate\Support\Facades\DB;

class PlayerSkillService
{
    /**
     * @param  int|null  $exp  опыт за действие; без него — skill_exp предмета (или 1)
     */
    public function gainExperienceSkill(Player $player, ?Skill $skill = null, ?ShareItem $shareItem = null, ?int $exp = null): void
    {
        if (! $skill) {
            return;
        }

        DB::transaction(function () use ($player, $skill, $shareItem, $exp): void {
            Player::whereKey($player->id)->lockForUpdate()->firstOrFail();
            $req = $this->getRequirement($skill->id, 1);
            $playerSkill = PlayerSkill::query()->lockForUpdate()->firstOrCreate(
                attributes: ['player_id' => $player->id, 'skill_id' => $skill->id],
                values: ['exp' => 0, 'exp_up' => $req?->exp_required ?? 1000, 'exp_diff' => $req?->exp_diff ?? 1000],
            );
            if ($playerSkill->wasRecentlyCreated) {
                return;
            }

            $expPerHit = $exp ?? (($shareItem && $shareItem->skill_exp) ? $shareItem->skill_exp : 1);
            $playerSkill->exp += $expPerHit;

            if ($playerSkill->exp >= $playerSkill->exp_up) {
                $playerSkill->lvl += 1;

                $req = $this->getRequirement($skill->id, $playerSkill->lvl);
                if ($req) {
                    $playerSkill->exp_up = $req->exp_required;
                    $playerSkill->exp_diff = $req->exp_diff;
                } else {
                    // Нет строки в skill_level_requirements (не заполнена таблица или потолок навыка):
                    // раньше exp_up оставался прежним и навык рос на +1 уровень с КАЖДОГО удара.
                    // Останавливаем рост, пока таблицу не дополнят.
                    $playerSkill->exp_up = 2147483647;
                }
            }

            $playerSkill->save();
        });
    }

    /**
     * Заклинание (атака или бафф) качает «Колдовство» и навык каждого магического оружия в руках
     * (посох / фолиант / сфера) — как физический удар качает навык оружия, которым нанесён.
     * Опыт «Колдовства» за каст = круг заклинания (1–7): старшие круги качают быстрее.
     */
    public function gainSpellExperience(Player $player, MagicSkill $spell): void
    {
        if ($spell->is_passive) {
            return;
        }

        $this->gainExperienceSkill($player, $spell->skill, exp: self::spellExperience($spell));

        $equip = $player->playerEquip;
        foreach ([$equip?->handLeft, $equip?->handRight] as $item) {
            $info = $item?->itemInfo;
            if ($info !== null && in_array((int) $info->skill_id, Skill::MAGIC_WEAPON_SKILL_IDS, true)) {
                $this->gainExperienceSkill($player, $info->skill, $info);
            }
        }
    }

    public static function spellExperience(MagicSkill $spell): int
    {
        return max(1, (int) $spell->level);
    }

    private function getRequirement(int $skillId, int $level): ?object
    {
        return SkillLevelRequirement::where('skill_id', $skillId)
            ->where('lvl', $level)
            ->first(['exp_required', 'exp_diff']);
    }
}
