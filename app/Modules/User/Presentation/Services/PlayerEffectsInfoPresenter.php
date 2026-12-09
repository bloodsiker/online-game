<?php

declare(strict_types=1);

namespace App\Modules\User\Presentation\Services;

use App\Modules\Forum\Domain\Services\ForumHtmlSanitizer;
use App\Modules\Interface\Application\DTOs\HeroEffectDTO;
use App\Modules\Interface\Application\Mappers\HeroPageViewMapper;
use App\Modules\Interface\Domain\Contracts\InterfaceReadRepository;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;
use App\Modules\Share\Domain\Enums\PassiveBonusStatType;
use App\Modules\Share\Domain\Enums\ShareItemStatType;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Временные эффекты персонажа для публичной страницы «Информация об эффектах»
 * и иконки на манекене. Берёт те же эффекты, что и рамка героя в игре.
 */
final class PlayerEffectsInfoPresenter
{
    public function __construct(
        private readonly InterfaceReadRepository $readRepository,
        private readonly HeroPageViewMapper $heroMapper,
        private readonly ForumHtmlSanitizer $html,
    ) {}

    /**
     * @return list<array{id: string, name: string, image: ?string, description: ?HtmlString, isCurse: bool,
     *     kind: string, remaining: int, stacks: int, dispellable: bool, source: ?string, skill: ?string,
     *     modifiers: list<array{label: string, value: string, positive: bool}>}>
     */
    public function effects(int $playerId): array
    {
        /** @var Collection<int, PlayerActiveEffect> $active */
        $active = $this->readRepository->getPlayerActiveEffects($playerId)
            ->loadMissing(['sourcePlayer.user', 'sourceMagicSkill'])
            ->values();
        $mapped = $this->heroMapper->mapEffects($active, now());

        return collect($mapped)->map(function (HeroEffectDTO $dto, int $index) use ($active): array {
            $activeEffect = $active[$index];
            $effect = $activeEffect->effect;
            $description = $this->html->clean($dto->description);

            return [
                'id' => $dto->id,
                'name' => $dto->name,
                'image' => $dto->image,
                'description' => $description === '' ? null : new HtmlString($description),
                'isCurse' => $dto->isCurse,
                'kind' => $dto->isCurse ? __('Отрицательный') : ($effect?->type === 'neutral' ? __('Нейтральный') : __('Положительный')),
                'remaining' => $dto->duration,
                'stacks' => max(1, (int) $activeEffect->stacks),
                'dispellable' => (bool) ($effect?->is_dispellable ?? true),
                'source' => $activeEffect->source_player_id !== $activeEffect->player_id
                    ? $activeEffect->sourcePlayer?->user?->name
                    : null,
                'skill' => $activeEffect->sourceMagicSkill?->name,
                'modifiers' => array_map(
                    fn (array $modifier): array => $this->formatModifier($modifier['type'], $modifier['value'], $modifier['percent']),
                    $this->modifiers($effect?->stat_modifiers),
                ),
                'rawModifiers' => $this->modifiers($effect?->stat_modifiers),
            ];
        })->sortBy(fn (array $effect): int => $effect['isCurse'] ? 1 : 0)->values()->all();
    }

    /**
     * Сумма характеристик со всех эффектов (как «Сумма эффектов» в референсе).
     *
     * @param  list<array<string, mixed>>  $effects
     * @return list<array{label: string, value: string, positive: bool}>
     */
    public function totals(array $effects): array
    {
        $sums = [];
        foreach ($effects as $effect) {
            foreach ($effect['rawModifiers'] as $modifier) {
                $key = $modifier['type'].'|'.($modifier['percent'] ? 1 : 0);
                $sums[$key] ??= ['type' => $modifier['type'], 'percent' => $modifier['percent'], 'value' => 0.0];
                $sums[$key]['value'] += $modifier['value'];
            }
        }

        return collect($sums)
            ->filter(static fn (array $sum): bool => abs($sum['value']) > 0.0001)
            ->map(fn (array $sum): array => $this->formatModifier($sum['type'], $sum['value'], $sum['percent']))
            ->values()
            ->all();
    }

    /** Оставшееся время: «1д 4ч», «1ч 34мин», «5мин 12сек». */
    public static function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $parts = [];
        if ($days > 0) {
            $parts[] = $days.__('д');
        }
        if ($hours > 0) {
            $parts[] = $hours.__('ч');
        }
        if ($minutes > 0 && $days === 0) {
            $parts[] = $minutes.__('мин');
        }
        if ($days === 0 && $hours === 0) {
            $parts[] = ($seconds % 60).__('сек');
        }

        return implode(' ', $parts);
    }

    /** @return list<array{type: string, value: float, percent: bool}> */
    private function modifiers(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $key => $entry) {
            if (is_array($entry)) {
                $type = (string) ($entry['type'] ?? '');
                $value = (float) ($entry['value'] ?? 0);
                $percent = ! empty($entry['is_percent']);
            } else {
                // Старый формат: {"attack": 5}
                $type = (string) $key;
                $value = (float) $entry;
                $percent = false;
            }

            if ($type === '' || $value === 0.0) {
                continue;
            }

            $result[] = ['type' => $type, 'value' => $value, 'percent' => $percent];
        }

        return $result;
    }

    /** @return array{label: string, value: string, positive: bool} */
    private function formatModifier(string $type, float $value, bool $percent): array
    {
        $label = PassiveBonusStatType::tryFrom($type)?->label()
            ?? ShareItemStatType::tryFrom($type)?->label()
            ?? $type;
        $number = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return [
            'label' => $label,
            'value' => ($value > 0 ? '+' : '').$number.($percent ? '%' : ''),
            'positive' => $value > 0,
        ];
    }
}
