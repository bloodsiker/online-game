<?php

declare(strict_types=1);

namespace App\Modules\MagicSkill\Presentation\ViewData;

use App\Modules\Share\Domain\Enums\PassiveBonusStatType;
use App\Modules\Skill\Infrastructure\Persistence\Models\Skill;

final class MageTrainerPageData
{
    public function make(array $data): array
    {
        $player = $data['user']->player;

        return [
            'name' => $data['structure']->name,
            'url' => route('mage_trainer', $data['structure']->id),
            'exitUrl' => route('location'),
            'magicLevel' => $player->skills->firstWhere('skill_id', Skill::SKILL_MAGIC_ID)?->lvl ?? 0,
            'intelligence' => (int) floor($player->intelligence),
            'wisdom' => (int) floor($player->wisdom),
            'tooltips' => $data['tooltips'],
            'books' => $data['books']->map(function (array $book): array {
                $skill = $book['skill'];
                $item = $book['shareItem'];
                $type = $skill->is_passive ? 'utility' : (in_array($skill->type, ['attack', 'debuff', 'heal'], true) ? $skill->type : 'buff');

                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'image' => $item->image,
                    'color' => $item->rarity->color(),
                    'count' => $book['count'],
                    'requirements' => $book['requirements']->values()->all(),
                    'alreadyLearned' => $book['alreadyLearned'],
                    'canLearn' => $book['canLearn'],
                    'infoUrl' => route('items.info.share', $item->id),
                    'learnUrl' => route('magic_skill.learn', $item->id),
                    'skill' => [
                        'id' => $skill->id, 'name' => $skill->name, 'image' => $skill->image,
                        'infoUrl' => route('magic_skill.info', $skill->id),
                        'badgeClass' => 'badge-'.$type,
                        'badgeLabel' => __(['utility' => 'Пассивка', 'attack' => 'Атака', 'debuff' => 'Дебафф', 'heal' => 'Лечение', 'buff' => 'Бафф'][$type]),
                        'mana' => $skill->mana_cost, 'minDamage' => $skill->min_damage, 'maxDamage' => $skill->max_damage,
                        'healing' => $skill->base_healing, 'cooldown' => $skill->cooldown, 'description' => $skill->description,
                        'effects' => $skill->skillEffects->map(fn ($effect): array => [
                            'id' => $effect->id, 'name' => $effect->name, 'chance' => $effect->pivot->chance,
                            'duration' => $effect->pivot->duration_seconds,
                            'bonusesHtml' => view('magic-skill::partials.effect-bonuses', compact('effect'))->render(),
                        ])->values()->all(),
                        'bonuses' => collect($skill->effects ?? [])->filter(fn ($entry) => is_array($entry) && ! empty($entry['type']))
                            ->map(fn ($entry) => PassiveBonusStatType::present($entry))->values()->all(),
                    ],
                ];
            })->values()->all(),
        ];
    }
}
