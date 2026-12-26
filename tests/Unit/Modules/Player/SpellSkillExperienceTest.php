<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Player;

use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkill;
use App\Modules\Player\Application\Services\PlayerSkillService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerEquipment;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;
use Mockery;
use Tests\TestCase;

final class SpellSkillExperienceTest extends TestCase
{
    public function test_spell_trains_sorcery_and_every_magic_weapon_in_hands_but_not_other_weapons(): void
    {
        $player = $this->playerHolding(Skill::SKILL_TOME_ID, Skill::SKILL_SPHERE_ID);
        $trained = $this->trainedSkills($player, $this->spell(passive: false));

        $this->assertSame([Skill::SKILL_MAGIC_ID, Skill::SKILL_TOME_ID, Skill::SKILL_SPHERE_ID], $trained);

        $swordsman = $this->playerHolding(5, null);
        $this->assertSame([Skill::SKILL_MAGIC_ID], $this->trainedSkills($swordsman, $this->spell(passive: false)));
    }

    public function test_passive_spell_trains_nothing(): void
    {
        $player = $this->playerHolding(Skill::SKILL_STAFF_ID, null);

        $this->assertSame([], $this->trainedSkills($player, $this->spell(passive: true)));
    }

    public function test_sorcery_experience_grows_with_spell_circle_while_weapons_keep_item_rate(): void
    {
        $player = $this->playerHolding(Skill::SKILL_STAFF_ID, null);
        $gained = [];
        $service = Mockery::mock(PlayerSkillService::class)->makePartial();
        $service->shouldReceive('gainExperienceSkill')->andReturnUsing(
            function (Player $p, ?Skill $skill, ?ShareItem $item = null, ?int $exp = null) use (&$gained): void {
                $gained[(int) $skill?->id] = $exp;
            }
        );

        $service->gainSpellExperience($player, $this->spell(passive: false, level: 5));

        $this->assertSame([Skill::SKILL_MAGIC_ID => 5, Skill::SKILL_STAFF_ID => null], $gained);
        $this->assertSame(1, PlayerSkillService::spellExperience($this->spell(passive: false, level: 1)));
        $this->assertSame(1, PlayerSkillService::spellExperience($this->spell(passive: false, level: 0)));
        $this->assertSame(7, PlayerSkillService::spellExperience($this->spell(passive: false, level: 7)));
    }

    /** @return list<int> */
    private function trainedSkills(Player $player, MagicSkill $spell): array
    {
        $trained = [];
        $service = Mockery::mock(PlayerSkillService::class)->makePartial();
        $service->shouldReceive('gainExperienceSkill')->andReturnUsing(function (Player $p, ?Skill $skill) use (&$trained): void {
            $trained[] = (int) $skill?->id;
        });
        $service->gainSpellExperience($player, $spell);

        return $trained;
    }

    private function spell(bool $passive, int $level = 1): MagicSkill
    {
        $spell = new MagicSkill(['is_passive' => $passive]);
        $spell->level = $level;
        $spell->setRelation('skill', $this->skill(Skill::SKILL_MAGIC_ID));

        return $spell;
    }

    private function playerHolding(?int $leftSkillId, ?int $rightSkillId): Player
    {
        $equip = new PlayerEquipment;
        $equip->setRelation('handLeft', $leftSkillId === null ? null : $this->weapon($leftSkillId));
        $equip->setRelation('handRight', $rightSkillId === null ? null : $this->weapon($rightSkillId));
        $player = new Player;
        $player->setRelation('playerEquip', $equip);

        return $player;
    }

    private function weapon(int $skillId): Item
    {
        $info = new ShareItem;
        $info->skill_id = $skillId;
        $info->setRelation('skill', $this->skill($skillId));
        $item = new Item;
        $item->setRelation('itemInfo', $info);

        return $item;
    }

    private function skill(int $id): Skill
    {
        $skill = new Skill;
        $skill->id = $id;

        return $skill;
    }
}
