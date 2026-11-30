<?php

declare(strict_types=1);

namespace App\Modules\MagicSkill\Presentation\ViewData;

use App\Modules\MagicSkill\Application\DTOs\MagicSkillPageDTO;
use App\Modules\MagicSkill\Infrastructure\Persistence\Models\MagicSkill;
use App\Modules\Share\Domain\Enums\PassiveBonusStatType;
use Carbon\Carbon;

class MagicSkillPageData
{
    public function make(MagicSkillPageDTO $page): array
    {
        $present = fn (MagicSkill $skill) => [
            'id' => $skill->id,
            'name' => $skill->name,
            'description' => $skill->description ?: '—',
            'image' => $skill->image,
            'type' => $skill->type,
            'support' => $skill->isBuffSkill(),
            'url' => route('magic_skill.info', $skill->id),
            'useUrl' => route('magic_skill.use', $skill->id),
            'mana' => (int) $skill->mana_cost,
            'minDamage' => (int) $skill->min_damage,
            'maxDamage' => (int) $skill->max_damage,
            'healing' => (int) $skill->base_healing,
            'cooldown' => $skill->cooldown > 0 ? format_cooldown($skill->cooldown) : '',
            'cooldownEnd' => $skill->pivot?->cooldown_end_at ? Carbon::parse($skill->pivot->cooldown_end_at)->timestamp : 0,
            'equipped' => (bool) $skill->pivot?->is_equipped,
            'targetType' => $skill->target_type,
            'effectsHtml' => view('magic-skill::partials.skill-effects', compact('skill'))->render(),
            'bonuses' => array_map(fn ($effect) => PassiveBonusStatType::present($effect), $skill->effects ?? []),
        ];

        $texts = ['Книга заклинаний', 'Настройте боевые приёмы и управляйте магией в бою.', 'Боевых:', 'Поддержки:', 'Пассивных:', 'Боевые заклинания', 'Нет боевых заклинаний', 'Баффы и исцеление', 'Нет баффов', 'Пассивные навыки', 'Нет пассивных навыков', 'Пассивки от рун', 'Нет активных пассивок от рун', 'Атака', 'Лечение', 'Бафф', 'Урон:', 'Лечение:', 'Кулдаун:', 'Показывать в бою', 'Применить', 'Применено', 'Ошибка при применении', 'Ошибка при сохранении', 'Перетащить', '— Себе —', 'с'];

        return [
            'active' => $page->activeSkills->map($present)->values()->all(),
            'passive' => $page->passiveSkills->map($present)->values()->all(),
            'runes' => $page->runePassives->values()->all(),
            'allies' => $page->allyTargets->map(fn ($ally) => ['id' => $ally->id, 'name' => $ally->user->name])->values()->all(),
            'labels' => array_combine($texts, array_map(fn ($text) => __($text), $texts)),
            'urls' => ['equip' => route('magic_skill.update'), 'order' => route('magic_skill.order')],
            'now' => now()->timestamp,
            'message' => session('message'),
        ];
    }
}
