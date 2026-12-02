<?php

declare(strict_types=1);

namespace App\Modules\Quest\Presentation\Services;

use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestDialogue;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestObjective;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestReward;

final class QuestDetailPagePresenter
{
    public function present(array $data): array
    {
        /** @var Quest $quest */
        $quest = $data['quest'];
        $npc = $data['npc'];
        $dialogue = $data['dialoguePage'];
        $progress = $data['clanProgress'] ?? $data['questPlayer'];
        $isClan = $quest->isClan();

        return [
            'quest' => [
                'id' => (int) $quest->id,
                'title' => (string) $quest->title,
                'description' => (string) ($dialogue instanceof QuestDialogue ? $dialogue->description : $quest->description),
                'isClan' => $isClan,
                'isMain' => $quest->isMain(),
            ],
            'npc' => [
                'id' => (int) $npc->id,
                'name' => (string) $npc->name,
                'image' => $npc->image ? asset($npc->image) : null,
                'description' => (string) $npc->description,
                'url' => route('npc', ['id' => $npc->id]),
            ],
            'inProgress' => (bool) $data['inProgress'],
            'isAcceptor' => (bool) ($data['isAcceptor'] ?? false),
            'canAccept' => (bool) ($data['canAccept'] ?? true),
            'canComplete' => (bool) $data['canComplete'],
            'showObjectives' => (bool) $data['showObjectives'],
            'dialogue' => $dialogue ? [
                'replyText' => (string) $dialogue->reply_text,
                'nextUrl' => $data['dialogueNextUrl'],
            ] : null,
            'currentStage' => $data['currentStage'] ? [
                'order' => (int) $data['currentStage']->order,
                'title' => (string) $data['currentStage']->title,
                'description' => (string) $data['currentStage']->description,
            ] : null,
            'stageMessage' => (string) ($data['stageMessage'] ?? ''),
            'acceptedBy' => $isClan && $data['inProgress'] ? (string) ($data['clanProgress']->user->name ?? '') : '',
            'objectives' => collect($data['visibleObjectives'])->map(function (QuestObjective $objective) use ($data): array {
                $need = (int) ($objective->required_amount ?? 1);
                $done = (int) ($data['progressMap'][$objective->id] ?? 0);

                return [
                    'id' => (int) $objective->id,
                    'description' => (string) ($objective->description ?? ''),
                    'need' => $need,
                    'done' => $done,
                    'complete' => (bool) $data['inProgress'] && $done >= $need,
                    'mapName' => $objective->map?->name,
                ];
            })->values()->all(),
            'rewards' => $data['canComplete'] ? collect($quest->rewards)->map(fn (QuestReward $reward): array => $this->reward($reward))->values()->all() : [],
            'progress' => $progress ? [
                'id' => (int) $progress->id,
                'revision' => (int) $progress->revision,
            ] : null,
            'urls' => [
                'take' => route('quest.take', ['id' => $quest->id, 'npc' => $npc->id]),
                'complete' => route('quest.complete', ['id' => $quest->id, 'npc' => $npc->id]),
                'npc' => route('npc', ['id' => $npc->id]),
                'itemInfoBase' => url('/item/info/s'),
            ],
            'message' => session('quest_error') ?? session('quest_success'),
            'labels' => [
                'questStage' => __('Этап квеста'),
                'stage' => __('Этап'),
                'yourGoal' => __('Ваша цель:'),
                'also' => __('А также:'),
                'pieces' => __('шт.'),
                'reward' => __('Награда:'),
                'experience' => __('опыта'),
                'coins' => __('монет'),
                'item' => __('предмет'),
                'locationAccess' => __('доступ к'),
                'location' => __('локации'),
                'clanPoints' => __('клановых очков'),
                'reputationPoints' => __('репутации'),
                'reputation' => __('репутация'),
                'noActiveClanQuest' => __('У вас уже есть активный клановый квест'),
                'accept' => __('Далее'),
                'take' => __('Взять квест'),
                'turnIn' => __('Сдать'),
                'complete' => __('Квест выполнен! Награда получена.'),
                'return' => __('Квесты'),
                'returnToNpc' => __('Вернуться к НПС'),
                'acceptor' => __('Квест принял:'),
                'notAcceptor' => __('Сдать квест может только тот, кто его принял.'),
                'clan' => __('Клан'),
                'inProgress' => __('В процессе'),
            ],
        ];
    }

    private function reward(QuestReward $reward): array
    {
        $type = $reward->type->value;
        $amount = (int) $reward->amount;
        $name = match ($type) {
            'exp' => '+'.$amount.' '.__('опыта'),
            'money' => '+'.$amount.' '.__('монет'),
            'item' => $reward->itemInfo?->name ?? __('предмет'),
            'location_access' => __('доступ к').' «'.($reward->location?->name ?? __('локации')).'»',
            'clan_points' => '+'.$amount.' '.__('клановых очков'),
            'reputation_points' => '+'.$amount.' '.__('репутации').' «'.($reward->reputation?->name ?? __('репутация')).'»',
            default => '',
        };

        return [
            'type' => $type,
            'amount' => $amount,
            'name' => (string) $name,
            'itemId' => $reward->itemInfo?->id,
            'rarityColor' => $reward->itemInfo?->rarity?->color() ?? '#666666',
            'itemUrl' => $reward->itemInfo ? route('items.info.share', ['id' => $reward->itemInfo->id]) : null,
        ];
    }
}
