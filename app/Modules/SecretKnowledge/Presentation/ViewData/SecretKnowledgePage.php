<?php

declare(strict_types=1);

namespace App\Modules\SecretKnowledge\Presentation\ViewData;

use App\Modules\SecretKnowledge\Infrastructure\Persistence\Models\BossKnowledgeManual;
use App\Modules\SecretKnowledge\Infrastructure\Persistence\Models\SecretKnowledgeSettings;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use Illuminate\Support\Collection;

final class SecretKnowledgePage
{
    /** @param  Collection<int, BossKnowledgeManual>  $manuals */
    public static function make(int $npc, ?SecretKnowledgeSettings $settings, int $points, int $bundles, Collection $manuals, ?array $activeStudy): array
    {
        return [
            'kind' => 'index',
            'points' => $points,
            'bundles' => $bundles,
            'bundle' => self::item($settings?->bundle),
            'minimumGain' => $settings?->knowledge_gain_min,
            'maximumGain' => $settings?->knowledge_gain_max,
            'activeStudy' => $activeStudy,
            'manuals' => $manuals->map(static fn (BossKnowledgeManual $manual): array => [
                ...self::manualState($manual),
                'book' => self::item($manual->manual),
                'part' => self::item($manual->bossPart),
                'required' => (int) $manual->required_knowledge,
                'monster' => $manual->monster ? [
                    'name' => $manual->monster->name,
                    'level' => $manual->monster->lvl,
                    'url' => route('info.monster.catalog', ['id' => $manual->monster->id]),
                ] : null,
                'studyUrl' => route('secret_knowledge.study', ['npc' => $npc, 'manual' => $manual->id]),
            ])->values(),
            'urls' => [
                'index' => route('secret_knowledge.index', ['npc' => $npc]),
                'rules' => route('secret_knowledge.rules', ['npc' => $npc]),
                'exit' => route('location'),
                'start' => route('secret_knowledge.bundle.start', ['npc' => $npc]),
                'complete' => route('secret_knowledge.bundle.complete', ['npc' => $npc]),
                'cancel' => route('secret_knowledge.bundle.cancel', ['npc' => $npc]),
            ],
            'labels' => [
                ...__('secret_knowledge'),
                'exit' => __('Выход'),
                'requirements' => __('Требования'),
                'yes' => __('Да'),
                'no' => __('Нет'),
            ],
        ];
    }

    /** Вкладка «Правила»: объясняет, как собирать вороха и получать части боссов. */
    public static function rules(int $npc, ?SecretKnowledgeSettings $settings): array
    {
        $min = $settings?->knowledge_gain_min;
        $max = $settings?->knowledge_gain_max;

        return [
            'kind' => 'rules',
            'urls' => [
                'index' => route('secret_knowledge.index', ['npc' => $npc]),
                'rules' => route('secret_knowledge.rules', ['npc' => $npc]),
                'exit' => route('location'),
            ],
            'rules' => [
                'gain' => $min === null ? null : ($min === $max ? (string) $min : $min.'–'.$max),
            ],
            'labels' => [
                ...__('secret_knowledge'),
                'exit' => __('Выход'),
            ],
        ];
    }

    public static function manualState(BossKnowledgeManual $manual): array
    {
        return [
            'id' => (int) $manual->id,
            'studied' => (bool) $manual->is_studied,
            'owned' => (bool) $manual->in_backpack,
        ];
    }

    private static function item(?ShareItem $item): ?array
    {
        return $item ? [
            'id' => (int) $item->id,
            'name' => (string) $item->name,
            'image' => $item->image,
            'color' => $item->rarity?->color(),
            'url' => route('items.info.share', ['id' => $item->id]),
        ] : null;
    }
}
