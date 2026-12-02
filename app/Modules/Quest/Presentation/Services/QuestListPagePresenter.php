<?php

declare(strict_types=1);

namespace App\Modules\Quest\Presentation\Services;

use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class QuestListPagePresenter
{
    public function __construct(private QuestRewardPresenter $rewards) {}

    public function present(array $data): array
    {
        $tab = $data['tab'];
        $clan = $tab === 'clan';
        $entries = $clan ? $data['clanQuests'] : $data['quests'];
        $targetInfo = $data['targetInfo'] ?? [];
        $rows = [];
        foreach ($entries as $entry) {
            $quest = $entry->quest;
            $completed = $entry->status === QuestPlayerStatus::COMPLETED;
            $progress = $entry->status === QuestPlayerStatus::IN_PROGRESS;
            $cooldown = $completed && $entry->reset_at?->isFuture()
                ? $entry->reset_at->locale(app()->getLocale())->diffForHumans(now(), true, false, 2) : null;
            $stages = [];
            foreach ($quest->stages as $stage) {
                $done = $completed || ($entry->current_stage_id !== null && $stage->order < $entry->currentStage?->order);
                $current = ! $completed && $stage->id === $entry->current_stage_id;
                if (! $done && ! $current) {
                    continue;
                }

                $stages[] = [
                    'id' => $stage->id, 'order' => $stage->order, 'title' => $stage->title,
                    'descriptionHtml' => $clan ? '' : $stage->description,
                    'done' => $done,
                    'objectives' => $this->objectives($entry->objectives->filter(fn ($objective) => $objective->questObjective->stage_id === $stage->id), $targetInfo),
                ];
            }
            $canCancel = $progress && (! $clan || (int) auth()->id() === (int) $entry->clan->owner_id);
            $rows[] = [
                'id' => (int) $entry->id,
                'title' => (string) $quest->title,
                'takenBy' => $clan ? $entry->user?->name : null,
                'descriptions' => $quest->dialogues->isNotEmpty()
                    ? $quest->dialogues->pluck('description')->all() : [(string) $quest->description],
                'hasStages' => $quest->stages->isNotEmpty(), 'stages' => $stages,
                'objectives' => $quest->stages->isEmpty() ? $this->objectives($entry->currentStageObjectives(), $targetInfo) : [],
                'completed' => $completed, 'progress' => $progress, 'cooldown' => $cooldown,
                'cancelUrl' => $canCancel ? route($clan ? 'quest.clan.cancel' : 'quest.cancel', ['id' => $entry->id]) : null,
                'turnIn' => $progress ? ($targetInfo['turnIn'][$entry->id] ?? null) : null,
                'giver' => $targetInfo['givers'][$entry->id] ?? null,
                'rewards' => $completed ? $quest->rewards->map(fn ($reward) => $this->rewards->format($reward))->values()->all() : [],
            ];
        }
        $tabs = [];
        foreach (['started' => 'Взятые', 'repeatable' => 'Повторяющиеся', 'completed' => 'Завершенные', 'clan' => 'Клановые'] as $key => $label) {
            $tabs[] = ['key' => $key, 'label' => __($label), 'url' => route('quests', ['tab' => $key])];
        }
        $labels = [];
        foreach (['Свернуть/Развернуть', 'Отказаться', 'Отменить', 'Доступен через', 'Выполнен', 'В процессе', 'взял:', 'Этап', 'Цель:', 'Текущая цель:', 'Мобы:', 'Где искать:', 'NPC:', 'Сдать:', 'Выдал квест:', 'Награда:', 'Нет клановых квестов', 'Нет квестов в этой категории', 'Вы действительно хотите отменить клановый квест?', 'Вы действительно хотите отказаться от квеста?', 'Действие', 'Обновить', 'Не удалось обновить квесты.'] as $key) {
            $labels[$key] = __($key);
        }

        return [
            'tab' => $tab, 'clan' => $clan, 'tabs' => $tabs, 'entries' => $rows, 'labels' => $labels,
            'title' => collect($tabs)->firstWhere('key', $tab)['label'],
            'exit' => ['url' => route('location'), 'label' => __('Вернуться')],
            'pagination' => $entries instanceof LengthAwarePaginator && $entries->hasPages() ? [
                'current' => $entries->currentPage(), 'previous' => $entries->previousPageUrl(),
                'next' => $entries->nextPageUrl(), 'pages' => $entries->getUrlRange(1, $entries->lastPage()),
            ] : null,
        ];
    }

    private function objectives(iterable $objectives, array $targetInfo): array
    {
        $rows = [];
        foreach ($objectives as $objective) {
            $definition = $objective->questObjective;
            if (! $definition) {
                continue;
            }
            $rows[] = [
                'id' => $objective->id, 'description' => (string) $definition->description,
                'done' => $definition->type === 'deliver' ? $definition->required_amount : $objective->amount,
                'required' => $definition->required_amount,
                'targets' => $targetInfo['objectives'][$objective->quest_objective_id] ?? null,
            ];
        }

        return $rows;
    }
}
