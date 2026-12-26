<?php

declare(strict_types=1);

namespace App\Modules\Npc\Presentation\Services;

use App\Modules\Festival\Application\Services\FestivalService;
use App\Modules\Npc\Application\DTOs\NpcPageDTO;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\SecretKnowledge\Application\Services\SecretKnowledgeService;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;

final class NpcPagePresenter
{
    public function __construct(
        private readonly FestivalService $festivals,
        private readonly SecretKnowledgeService $secretKnowledge,
    ) {}

    public function present(NpcPageDTO $page): array
    {
        $npc = $page->npc;
        $secretSettings = $this->secretKnowledge->settings();
        $festivalSettings = $this->festivals->settings();
        $canSecretKnowledge = $secretSettings !== null
            && (int) $secretSettings->npc?->location_id === (int) $page->player->user->location_id
            && (int) $secretSettings->npc_id === (int) $npc->id;
        $canFestival = $festivalSettings !== null
            && (int) $festivalSettings->npc?->location_id === (int) $page->player->user->location_id
            && (int) $festivalSettings->npc_id === (int) $npc->id;

        return [
            'npc' => [
                'id' => (int) $npc->id,
                'name' => (string) $npc->name,
                'image' => $npc->image ? asset($npc->image) : null,
                'description' => (string) $npc->description,
                'location' => $npc->location?->name,
            ],
            'returnUrl' => route('location'),
            'message' => $page->message,
            'messageType' => $page->messageType,
            'tradePost' => $npc->activeTradePost ? [
                'name' => (string) $npc->activeTradePost->name,
                'url' => route('trade.show', $npc->activeTradePost->id),
            ] : null,
            'dialogue' => $page->dialogueStartNode ? [
                'title' => (string) $page->dialogueStartNode->title,
                'url' => route('npc.dialogue', ['id' => $npc->id]),
            ] : null,
            'structures' => $npc->structures->map(fn (Structure $structure) => $this->structure($structure, $page))->filter()->values()->all(),
            'reputationShops' => $page->reputationShops->map(fn ($reputation) => [
                'name' => (string) $reputation->name,
                'url' => route('reputation.shop', ['id' => $reputation->id]),
            ])->values()->all(),
            'availableQuests' => $page->quests->map(fn (Quest $quest) => [
                'id' => (int) $quest->id,
                'title' => (string) $quest->title,
                'url' => route('quest', ['id' => $quest->id, 'npc' => $npc->id]),
                'isClan' => $quest->isClan(),
                'isMain' => $quest->type->isMain(),
                'isFeat' => (bool) ($quest->is_feat ?? false),
                'declineUrl' => isset($quest->reputation_id) ? route('reputation.decline', $quest->reputation_id) : null,
            ])->values()->all(),
            'cooldowns' => $page->questsOnCooldown->map(fn ($cooldown) => [
                'title' => (string) ($cooldown->label ?? (($cooldown->quest?->isClan() ? '['.__('Клан').'] ' : '').($cooldown->quest?->title ?? ''))),
                'diff' => (string) $cooldown->diff,
            ])->values()->all(),
            'questsInProgress' => $page->questsInProgress->map(fn (Quest $quest) => $this->inProgressQuest($quest, $npc->id))->values()->all(),
            'actions' => [
                'clanRegistrar' => $page->isClanRegistrar ? ['title' => __('Регистрация клана'), 'url' => route('clan')] : null,
                'secretKnowledge' => $canSecretKnowledge ? ['title' => __('secret_knowledge.npc_action'), 'button' => __('secret_knowledge.npc_button'), 'url' => route('secret_knowledge.index', ['npc' => $npc->id])] : null,
                'festival' => $canFestival ? ['title' => __('festival.npc_action'), 'button' => __('festival.npc_button'), 'url' => route('festival.index', ['npc' => $npc->id])] : null,
            ],
            'hasRows' => (bool) ($npc->activeTradePost
                || $page->dialogueStartNode
                || $npc->structures->count()
                || $page->reputationShops->count()
                || $page->quests->count()
                || $page->questsOnCooldown->count()
                || $page->questsInProgress->count()
                || $page->isClanRegistrar
                || $canSecretKnowledge
                || $canFestival),
            'labels' => [
                'quests' => __('Квесты'),
                'return' => __('Вернуться в локацию'),
                'talk' => __('Поговорить'),
                'next' => __('Далее'),
                'take' => __('Взять'),
                'turnIn' => __('Сдать'),
                'decline' => __('Отказ'),
                'noQuests' => __('Квестов нет'),
                'unavailable' => __('Недоступен'),
                'repeatAfter' => __('Повторный проход через:'),
                'inProgress' => __('В процессе'),
                'stage' => __('Этап'),
                'clan' => __('Клан'),
            ],
        ];
    }

    private function structure(Structure $structure, NpcPageDTO $page): ?array
    {
        $entries = [
            ['test' => $structure->isShop(), 'route' => 'shop', 'icon' => 'img/icon/qst_store.gif'],
            ['test' => $structure->isBarterShop(), 'route' => 'barter_shop', 'icon' => 'img/icon/qst_store.gif'],
            ['test' => $structure->isExchange(), 'route' => 'exchange', 'icon' => 'img/icon/qst_store.gif'],
            ['test' => $structure->isClanSkillHall() && $page->hasClanMembership, 'route' => 'clan_skill_hall', 'icon' => 'img/icon/qst_default_start_new_m.gif'],
            ['test' => $structure->isReputationExchange(), 'route' => 'reputation_exchange', 'icon' => 'img/icon/qst_store.gif'],
            ['test' => $structure->isHolidayGiftPoint(), 'route' => 'holiday_gifts.point', 'icon' => 'img/icon/qst_dlg_m.gif'],
            ['test' => $structure->isMageTrainer(), 'route' => 'mage_trainer', 'icon' => 'img/icon/qst_store.gif'],
        ];

        foreach ($entries as $entry) {
            if ($entry['test']) {
                return ['title' => (string) $structure->name, 'url' => route($entry['route'], ['id' => $structure->id]), 'icon' => asset($entry['icon'])];
            }
        }

        return null;
    }

    private function inProgressQuest(Quest $quest, int $npcId): array
    {
        $stage = $quest->currentStage;
        $progress = $quest->questPlayer;
        $objectives = $stage ? $quest->objectives->where('stage_id', $stage->id) : $quest->objectives;

        return [
            'id' => (int) $quest->id,
            'title' => (string) $quest->title,
            'url' => route('quest', ['id' => $quest->id, 'npc' => $npcId]),
            'isClan' => $quest->isClan(),
            'canComplete' => (bool) $quest->canComplete,
            'stage' => $stage ? ['order' => (int) $stage->order, 'title' => (string) $stage->title] : null,
            'objectives' => $objectives->map(function ($objective) use ($progress): array {
                $itemProgress = $progress?->objectives?->firstWhere('quest_objective_id', $objective->id);
                $done = $objective->type === 'deliver' ? $objective->required_amount : ($itemProgress?->amount ?? 0);

                return ['description' => (string) $objective->description, 'done' => (int) $done, 'need' => (int) $objective->required_amount];
            })->values()->all(),
            'progress' => $progress ? [
                'id' => (int) $progress->id,
                'revision' => (int) $progress->revision,
                'completeUrl' => route('quest.complete', ['id' => $quest->id, 'npc' => $npcId]),
            ] : null,
        ];
    }
}
