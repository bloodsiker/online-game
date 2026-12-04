<?php

declare(strict_types=1);

namespace App\Modules\User\Application\ItemTooltip;

use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipDto;
use App\Modules\Item\Application\ItemTooltip\Strategy\ItemTooltipStrategyInterface;
use App\Modules\User\Presentation\Services\PlayerEffectsInfoPresenter;

/** Тултип иконки временных эффектов на публичной странице игрока — в дизайне тултипа предметов. */
final readonly class PlayerEffectsTooltipStrategy implements ItemTooltipStrategyInterface
{
    /** @param list<array<string, mixed>> $effects */
    public function __construct(
        private string $tooltipId,
        private array $effects,
    ) {}

    public function collect(ItemTooltipCollector $collector): void
    {
        if ($this->effects === []) {
            return;
        }

        $collector->add(new ItemTooltipDto(
            id: $this->tooltipId,
            title: e(__('Временные эффекты')),
            color: '#2e7d1e',
            image: '',
            kind: '',
            price: '',
            diamond: '',
            lev: [],
            skills: [],
            desc: '',
            store: false,
            nogive: false,
            noweight: false,
            nosell: false,
            stats: array_map(fn (array $effect): array => [
                'title' => $this->effectTitle($effect),
                'value' => e(PlayerEffectsInfoPresenter::formatDuration((int) $effect['remaining'])),
            ], $this->effects),
        ));
    }

    /** @param array<string, mixed> $effect */
    private function effectTitle(array $effect): string
    {
        $image = $effect['image']
            ? '<img src="'.e((string) $effect['image']).'" width="18" height="18" alt="" style="vertical-align:middle;margin-right:4px;border:1px solid #b38a5a;object-fit:cover;">'
            : '';
        $stacks = $effect['stacks'] > 1 ? ' ×'.(int) $effect['stacks'] : '';

        return $image.'<span style="color:'.($effect['isCurse'] ? '#ba0000' : '#2e7d1e').'">'.e((string) $effect['name']).$stacks.'</span>';
    }
}
