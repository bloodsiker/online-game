<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\ViewData;

use App\Modules\Clan\Domain\Enums\ClanJoinRequestStatus;
use App\Modules\Clan\Domain\Enums\ClanPermission;
use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanWarehouse;
use App\Modules\Forum\Domain\Services\ForumHtmlSanitizer;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ClanWarehouseItemTooltipStrategy;
use App\Modules\Quest\Domain\Enums\QuestPlayerStatus;
use App\Modules\Quest\Domain\Enums\QuestRewardType;
use App\Modules\Quest\Infrastructure\Persistence\Models\Quest;
use App\Modules\Quest\Infrastructure\Persistence\Models\QuestClanProgress;
use App\Modules\Share\Domain\Enums\PassiveBonusStatType;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

final class ClanPage
{
    private const TABS = [
        'member' => 'Состав клана',
        'role' => 'Звания',
        'information' => 'Информация',
        'characteristics' => 'Характеристики',
        'skills' => 'Навыки',
        'quests' => 'Квесты',
        'boss' => 'Башня',
        'storage' => 'clan.warehouse_tab',
        'logs' => 'Логи',
    ];

    public function __construct(
        private readonly ForumHtmlSanitizer $html,
        private readonly ClanBossViewData $boss,
        private readonly ItemTooltipCollector $tooltips,
    ) {}

    public function respond(string $tab, array $data): View|JsonResponse
    {
        $userId = (int) auth()->id();
        $page = [
            'tab' => $tab,
            'title' => __(self::TABS[$tab]),
            'data' => match ($tab) {
                'member' => $this->member($data, $userId),
                'role' => $this->role($data),
                'information' => $this->information($data),
                'characteristics' => $this->characteristics($data),
                'skills' => $this->skills($data),
                'quests' => $this->quests($data),
                'boss' => $this->boss->build($data, $userId),
                'storage' => $this->storage($data),
                'logs' => $this->logs($data),
            },
        ];

        if (request()->expectsJson()) {
            return response()->json($page)->header('Cache-Control', 'no-store, private');
        }

        $tabs = [];
        foreach (self::TABS as $key => $label) {
            $tabs[] = ['key' => $key, 'label' => __($label), 'url' => route('clan.'.$key)];
        }

        return view('clan::vue-page', ['page' => $page, 'tabs' => $tabs]);
    }

    public function unavailable(string $message): RedirectResponse|JsonResponse
    {
        return request()->expectsJson()
            ? response()->json(['message' => $message, 'redirect' => route('clan')], 403)
            : redirect()->route('clan')->with('message', $message);
    }

    private function storage(array $data): array
    {
        $items = $data['items'];

        return [
            'message' => $data['message'],
            'tooltips' => $this->tooltips->collectFrom(new ClanWarehouseItemTooltipStrategy($items))->all(),
            'warehouses' => $items->groupBy('structure_id')->map(function ($entries): array {
                $structure = $entries->first()->structure;
                $map = $structure->location?->map;

                return [
                    'id' => $structure->id,
                    'title' => $map ? $structure->name.' — '.$map->name : $structure->name,
                    'items' => $entries->map(static function (ClanWarehouse $entry): array {
                        $item = $entry->item;
                        $depositor = $entry->depositor;

                        return [
                            'id' => $entry->id,
                            'itemId' => $item->id,
                            'name' => $item->getNameWithTreasureTerritory().($item->upgrade_lvl > 0 ? ' +'.$item->upgrade_lvl : ''),
                            'image' => $item->itemInfo->image,
                            'count' => (int) $entry->count,
                            'url' => route('items.info', $item->id),
                            'depositor' => $depositor ? [
                                'name' => $depositor->name,
                                'url' => route('info.user', $depositor->id),
                            ] : null,
                        ];
                    })->values(),
                ];
            })->values(),
        ];
    }

    private function member(array $data, int $userId): array
    {
        $members = $data['rows']->where('type', 'member')->values();
        $requests = $data['rows']->where('type', 'request')->values();
        $canPromote = $data['membership']->role->hasPermission(ClanPermission::CHANGE_RANKS);

        return [
            'experience' => $data['clan']->experience,
            'onlineCount' => $data['onlineCount'],
            'leaderRoleId' => $data['leaderRole']?->id,
            'roles' => $data['allRoles']->map(fn ($role) => ['id' => $role->id, 'name' => $role->name])->values(),
            'saveRoles' => $canPromote ? route('clan.member.save-roles') : null,
            'invite' => $data['canInvite'] ? route('clan.invite') : null,
            'requestTitle' => __('clan.requests.heading'),
            'acceptLabel' => __('clan.application.accept'),
            'declineLabel' => __('clan.application.decline'),
            'members' => $members->map(function (array $row) use ($data, $userId): array {
                $user = $row['user'];
                $role = $row['role'];

                return [
                    ...self::player($user, $data['clan']),
                    ...$this->location($user),
                    'role' => ['id' => $role->id, 'name' => $role->name],
                    'online' => $row['is_online'],
                    'lastSeen' => $user->last_online_at?->format('j M Y H:i') ?? '--',
                    'experience' => $row['membership']->experience_contributed,
                    'points' => $row['membership']->points,
                    'leave' => ! $role->is_leader && $user->id === $userId ? route('clan.member.leave') : null,
                    'kick' => $data['canKick'] && ! $role->is_leader && $user->id !== $userId
                        ? route('clan.member.kick', $user->id) : null,
                ];
            }),
            'requests' => $requests->map(function (array $row) use ($data): array {
                $application = $data['canInvite'] && $row['status'] === ClanJoinRequestStatus::REQUEST;
                $invitation = $data['canInvite'] && $row['status'] === ClanJoinRequestStatus::INVITE;

                return [
                    ...self::player($row['user'], $row['user']->clanMembership?->clan),
                    ...$this->location($row['user']),
                    'requestId' => $row['id'],
                    'status' => $row['status']->label(),
                    'accept' => $application ? route('clan.application.accept', $row['id']) : null,
                    'decline' => $application ? route('clan.application.decline', $row['id']) : null,
                    'cancel' => $invitation ? route('clan.request.cancel', $row['id']) : null,
                ];
            }),
        ];
    }

    public static function player(User $user, ?Clan $clan = null): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'level' => $user->player?->lvl ?? '?',
            'url' => route('info.user', $user->id),
            'clan' => $clan?->icon ? [
                'name' => $clan->name,
                'icon' => Storage::disk('public')->url($clan->icon),
                'url' => route('clan.public', $clan->id),
            ] : null,
        ];
    }

    private function location(User $user): array
    {
        $location = $user->currentLocation;

        return [
            'location' => $location?->name ?? '--',
            'mapUrl' => $location?->map?->slug ? route('map.public', $location->map->slug).'#'.$location->id : null,
        ];
    }

    private function role(array $data): array
    {
        return [
            'permissions' => array_map(fn ($perm) => [
                'key' => $perm->value, 'label' => $perm->label(),
                'lines' => array_map('trim', explode('<br>', $perm->columnTitle())),
            ], $data['permissions']),
            'roles' => $data['roles']->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'editable' => ! $role->is_leader && $data['canChangePerms'],
                'delete' => $data['canChangePerms'] && ! $role->is_default && ! $role->is_leader ? route('clan.role.delete', $role->id) : null,
                'flags' => array_values(array_map(fn ($permission) => $permission->value,
                    array_filter($data['permissions'], $role->hasPermission(...)))),
            ])->values(),
            'save' => $data['canChangePerms'] ? route('clan.role.save') : null,
            'add' => $data['canChangePerms'] ? route('clan.role.add') : null,
        ];
    }

    private function information(array $data): array
    {
        $clan = $data['clan'];

        return [
            'description' => $clan->description ?? '',
            'news' => [$clan->news_1 ?? '', $clan->news_2 ?? '', $clan->news_3 ?? ''],
            'saveDescription' => $data['canChangeNews'] ? route('clan.information.save-description') : null,
            'saveNews' => $data['canChangeNews'] ? route('clan.information.save-news') : null,
        ];
    }

    private function characteristics(array $data): array
    {
        $clan = $data['clan'];
        $next = $data['nextLevel'];
        $paid = $clan->hasPaidTax();
        $paidUntil = $clan->tax_paid_until?->format('d.m.Y H:i');

        return [
            'name' => $clan->name,
            'created' => $clan->created_at?->format('d.m.Y H:i') ?? '—',
            'level' => $clan->lvl,
            'experience' => number_format((float) $clan->experience, 2, '.', ' '),
            'taxPaid' => $paid,
            'tax' => $paid ? $paidUntil : ($paidUntil ? __('Просрочен с').' '.$paidUntil : __('Не оплачен')),
            'next' => $next ? [
                'level' => $next->level,
                'hint' => __('требуется :amount опыта', ['amount' => number_format((float) $next->experience_required, 2, '.', ' ')]),
                'remaining' => number_format($data['experienceToNextLevel'], 2, '.', ' '),
                'progress' => min(100, round($data['progressPercent'])),
                'current' => number_format(max(0, (float) $clan->experience - $data['currentLevelExperience']), 2, '.', ' '),
                'required' => number_format(max(1, (float) $next->experience_required - $data['currentLevelExperience']), 2, '.', ' '),
            ] : null,
        ];
    }

    private function skills(array $data): array
    {
        return [
            'name' => $data['clan']->name,
            'level' => $data['clan']->lvl,
            'points' => format_money($data['clan']->points),
            'skills' => $data['definitions']->map(function ($definition) use ($data): array {
                $level = $data['learnedMap'][$definition->id] ?? 0;
                $spell = ($definition->levels->firstWhere('level', $level) ?? $definition->levels->firstWhere('level', 1))?->magicSkill;
                $icon = $spell?->image ?: $definition->icon ?: asset('img/icon/qst_default_start_new_m.gif');
                $effects = $spell ? array_map(static fn (array $effect): string => sprintf('+%s%s %s', $effect['value'] ?? 0,
                    empty($effect['is_percent']) ? '' : '%',
                    PassiveBonusStatType::tryFrom($effect['type'] ?? '')?->label() ?? ($effect['type'] ?? '')), $spell->effects ?? []) : [];

                return [
                    'id' => $definition->id, 'name' => $definition->name, 'description' => $definition->description,
                    'level' => $level, 'maxLevel' => $definition->max_level, 'icon' => $icon,
                    'effects' => $effects,
                    'spell' => $spell ? [
                        'name' => $spell->name, 'passive' => $spell->is_passive,
                        'description' => strip_tags((string) $spell->description),
                        'url' => route('magic_skill.info', $spell->id),
                        'meta' => [
                            ['label' => __('Тип'), 'value' => $spell->is_passive ? __('Пассивный навык') : __('Активный навык')],
                            ['label' => __('Уровень'), 'value' => $spell->level],
                            ...array_map(fn ($effect) => ['label' => __('Бонус'), 'value' => $effect], $effects),
                        ],
                    ] : null,
                ];
            })->values(),
        ];
    }

    private function quests(array $data): array
    {
        $completed = QuestClanProgress::query()
            ->where('clan_id', $data['clan']->id)
            ->where('status', QuestPlayerStatus::COMPLETED)
            ->whereIn('quest_id', $data['availableQuests']->modelKeys())
            ->selectRaw('quest_id, MAX(reset_at) as reset_at')
            ->groupBy('quest_id')->get()->keyBy('quest_id');

        return [
            'active' => $data['activeQuests']->filter(fn ($progress) => $progress->quest !== null)->map(fn ($progress) => [
                'id' => $progress->id, 'title' => $progress->quest->title,
                'player' => $progress->user?->name ?? '—',
                'started' => $progress->created_at?->locale(app()->getLocale())->diffForHumans(),
                'cancel' => $data['isLeader'] ? route('quest.clan.cancel', $progress->id) : null,
                'objectives' => $progress->currentStageObjectives()->filter(fn ($item) => $item->questObjective !== null)->map(function ($item): array {
                    $objective = $item->questObjective;
                    $need = $objective->required_amount;
                    $done = $objective->type === 'deliver' ? $need : $item->amount;

                    return ['id' => $item->id, 'label' => $objective->description, 'done' => $done, 'need' => $need,
                        'percent' => $need > 0 ? min(100, round($done * 100 / $need)) : 0];
                })->values(),
                'rewards' => $this->questRewards($progress->quest),
            ])->values(),
            'available' => $data['availableQuests']->map(fn ($quest) => [
                'id' => $quest->id, 'title' => $quest->title,
                'description' => $this->html->clean($quest->description),
                'active' => $data['activeQuests']->contains('quest_id', $quest->id),
                'cooldown' => $this->cooldown($completed->get($quest->id)?->reset_at),
                'period' => __(match ($quest->reset_period) {
                    86400 => 'раз в сутки', 172800 => 'раз в 2 дня', 259200 => 'раз в 3 дня',
                    604800 => 'раз в неделю', default => 'повторяемый',
                }),
                'objectives' => $quest->objectives->pluck('description')->values(),
                'rewards' => $this->questRewards($quest),
            ])->values(),
            'history' => $data['history']->map(fn ($record) => [
                'id' => $record->id, 'title' => $record->quest?->title ?? '—', 'player' => $record->user?->name ?? '—',
                'completed' => $record->completed_at?->format('d.m.Y H:i'),
                'reset' => $record->reset_at !== null, 'cooldown' => $this->cooldown($record->reset_at),
            ])->values(),
        ];
    }

    private function cooldown(mixed $resetAt): ?string
    {
        return $resetAt && now()->lt($resetAt)
            ? $resetAt->locale(app()->getLocale())->diffForHumans(now(), true, false, 2) : null;
    }

    private function questRewards(Quest $quest): array
    {
        return $quest->rewards->map(fn ($reward) => match ($reward->type) {
            QuestRewardType::EXP => '+'.$reward->amount.' '.__('опыта'),
            QuestRewardType::MONEY => '+'.$reward->amount.' '.__('монет'),
            QuestRewardType::CLAN_POINTS => '+'.$reward->amount.' '.__('клановых очков'),
            QuestRewardType::ITEM => ($reward->amount > 1 ? $reward->amount.'x ' : '').($reward->itemInfo?->name ?? __('предмет')),
            default => null,
        })->filter()->values()->all();
    }

    private function logs(array $data): array
    {
        $logs = $data['logs'];

        return [
            'url' => route('clan.logs'), 'filterAction' => $data['filterAction'], 'filterUser' => $data['filterUser'],
            'actions' => array_map(fn ($action) => ['key' => $action->value, 'label' => $action->label()], $data['actions']),
            'rows' => $logs->getCollection()->map(fn ($log) => [
                'id' => $log->id, 'date' => $log->created_at->format('d.m.Y H:i'), 'action' => $log->action->label(),
                'user' => $log->user?->name ?? '—', 'detail' => $log->details,
            ])->values(),
            'pagination' => self::pagination($logs),
        ];
    }

    public static function pagination(LengthAwarePaginator $paginator): array
    {
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $from = max(1, $current - 5);
        $to = min($last, $current + 5);
        $numbers = $from <= $to ? range($from, $to) : [];
        $numbers = array_values(array_unique([1, ...$numbers, $last]));

        return [
            'current' => $current, 'last' => $last,
            'prev' => $paginator->previousPageUrl(), 'next' => $paginator->nextPageUrl(),
            'pages' => array_map(fn (int $page) => ['number' => $page, 'url' => $paginator->url($page)], $numbers),
        ];
    }
}
