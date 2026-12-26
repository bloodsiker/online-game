<?php

declare(strict_types=1);

namespace App\Modules\Reputation\Presentation\Services;

use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Reputation\Application\DTOs\ReputationListPageDTO;
use App\Modules\Reputation\Application\DTOs\ReputationPageDTO;

final class ReputationPagePresenter
{
    public function __construct(private readonly PlayerStatService $stats) {}

    public function listing(ReputationListPageDTO $page): array
    {
        return [
            'kind' => 'list',
            'title' => __('Репутации'),
            'rating' => $page->reputationRating,
            'cards' => $page->playerReputations->map(function (array $entry): array {
                $rep = $entry['reputation'];
                $points = (int) $entry['pr']->points;
                $current = $entry['currentTier'];
                $next = $entry['nextTier'];
                $min = (int) ($current?->min_points ?? 0);
                $max = $next?->min_points ?? $rep->tiers->max('min_points');

                return [
                    'id' => $rep->id,
                    'name' => $rep->name,
                    'url' => route('reputation.index', $rep->id),
                    'description' => $rep->description,
                    'emblem' => $entry['earnedMedalTier']?->medalIconUrl(),
                    'npc' => $rep->npc?->name,
                    'rank' => $current?->medal_name ?? __('Нейтральный'),
                    'nextRank' => $next?->medal_name,
                    'hasNext' => $next !== null,
                    'points' => $points,
                    'max' => $max,
                    'percent' => $next ? $this->percent($points, $min, (int) $max) : 100,
                ];
            })->values()->all(),
        ];
    }

    public function detail(ReputationPageDTO $page): array
    {
        $rep = $page->reputation;
        $points = (int) $page->pr->points;
        $current = $page->currentTier;
        $next = $rep->tiers->firstWhere('min_points', '>', $points);
        $min = (int) ($current?->min_points ?? 0);
        $max = (int) ($next?->min_points ?? $current?->max_points ?? $points);
        $medals = [];

        foreach ($rep->tiers as $tier) {
            foreach ([false, true] as $feat) {
                $name = $feat ? $tier->feat_medal_name : $tier->medal_name;
                if (! $name) {
                    continue;
                }

                $needsFeat = $feat || ($tier->feat_quest_id && ! $tier->feat_medal_name);
                $earned = ($feat ? $page->earnedFeatMedals : $page->earnedMedals)->contains('id', $tier->id);
                $needsFeatNow = $needsFeat && $points >= $tier->min_points;
                $id = $tier->id.($feat ? '_feat' : '_regular');
                $medals[] = [
                    'id' => $id,
                    'name' => $name,
                    'feat' => $feat,
                    'image' => ($feat ? $tier->featMedalIconUrl() : $tier->medalIconUrl()) ?? asset('img/bg/empty_slot.gif'),
                    'earned' => $earned,
                    'rating' => $feat ? $tier->featMedalRating() : $tier->regularMedalRating(),
                    'date' => $page->earnedMedalDates[$id] ?? null,
                    'description' => $needsFeat ? $tier->feat_description : null,
                    'condition' => $tier->min_points.' '.__($needsFeat ? 'репутации + подвиг' : 'репутации'),
                    'state' => __($earned ? 'Получена' : ($needsFeatNow ? 'Требуется подвиг' : 'Не получена')),
                ];
            }
        }

        $quest = $page->activeQuest?->quest;

        return [
            'kind' => 'detail',
            'title' => $rep->name,
            'back' => route('reputation.list', ['group' => $page->group]),
            'points' => $points,
            'rating' => (int) $page->player->reputation_rating,
            'rank' => $current ? ($current->medal_name ?? __('Без звания')) : null,
            'next' => $next ? ['name' => $next->medal_name ?? __('следующего уровня'), 'remaining' => $next->min_points - $points] : null,
            'percent' => $this->percent($points, $min, $max),
            'progressHint' => max(0, $points - $min).' '.__('из').' '.($max > $min ? $max - $min : '∞'),
            'perks' => $page->rankPerks,
            'medals' => $medals,
            'quest' => $quest ? [
                'title' => $quest->title,
                'objectives' => $quest->objectives->map(fn ($objective): array => [
                    'id' => $objective->id,
                    'description' => $objective->description,
                    'done' => $page->progressMap[$objective->id] ?? 0,
                    'required' => $objective->required_amount,
                ])->values()->all(),
            ] : null,
            'cooldown' => $page->cooldownDiff,
            'message' => $page->message,
            'messageType' => $page->messageType,
            'stats' => $page->message && $page->messageType === 'success' ? $this->stats($page) : null,
        ];
    }

    /** Полоски героя после успешного действия; лист характеристик считается один раз. */
    private function stats(ReputationPageDTO $page): array
    {
        $sheet = $this->stats->resolve($page->player);

        return [
            'experience' => $page->player->getPercentExp(),
            'lvl' => $page->player->lvl,
            'hp' => ['current' => $page->player->hp_now, 'max' => $sheet->getHpMax()],
            'mp' => ['current' => $page->player->mp_now, 'max' => $sheet->getMpMax()],
            'money' => $page->player->user->money,
            'diamond' => $page->player->user->diamond,
        ];
    }

    private function percent(int $points, int $min, int $max): int
    {
        return $max > $min ? max(0, min(100, (int) round(($points - $min) * 100 / ($max - $min)))) : 100;
    }
}
