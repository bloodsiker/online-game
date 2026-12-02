<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\ViewData;

use App\Modules\Share\Domain\Enums\ItemRarity;
use App\Modules\Share\Domain\Enums\PassiveBonusStatType;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\CarbonInterval;
use Illuminate\Support\Facades\Storage;

final class ClanStructurePageData
{
    public function make(string $template, array $data, array $state): array
    {
        $page = match ($template) {
            'clan::treasury.index' => $this->treasury($data),
            'clan_skill_hall::index' => $this->skills($data),
            'clan_boss::index' => $this->boss($data),
        };

        return $page + $state + [
            'message' => session('success') ?? session('message'),
            'failed' => session()->has('message'),
            'serverTime' => now()->timestamp,
            'exitUrl' => route('location'),
        ];
    }

    private function treasury(array $data): array
    {
        $logs = $data['logs'];
        $current = $logs->currentPage();
        $last = $logs->lastPage();
        $from = max(1, $current - 5);
        $to = min($last, $current + 5);
        $pages = [];
        if ($from > 1) {
            $pages[] = ['number' => 1, 'url' => $logs->url(1), 'active' => false];
            if ($from > 2) {
                $pages[] = ['ellipsis' => true];
            }
        }
        for ($number = $from; $number <= $to; $number++) {
            $pages[] = ['number' => $number, 'url' => $logs->url($number), 'active' => $number === $current];
        }
        if ($to < $last) {
            if ($to < $last - 1) {
                $pages[] = ['ellipsis' => true];
            }
            $pages[] = ['number' => $last, 'url' => $logs->url($last), 'active' => false];
        }

        return [
            'kind' => 'treasury', 'url' => route('clan.treasury', $data['clanWarehouse']->id),
            'clanUrl' => route('clan.member'), 'clanName' => $data['clan']->name,
            'treasury' => $data['clan']->treasury, 'money' => $data['membership']->user->money,
            'diamonds' => $data['membership']->user->diamond,
            'taxPaidUntil' => $data['clan']->tax_paid_until?->format('d.m.Y H:i'),
            'taxPaid' => $data['taxPaid'], 'canPayTax' => $data['canPayTax'], 'taxAmount' => $data['taxAmount'],
            'canWithdraw' => $data['canWithdraw'], 'isLeader' => $data['isLeader'],
            'logs' => $logs->map(fn ($log) => [
                'id' => $log->id, 'date' => $log->created_at->format('d.m.Y H:i'), 'name' => $log->user?->name,
                'amount' => $log->amount, 'balance' => $log->balance_after, 'action' => $log->action,
            ])->all(),
            'pagination' => ['visible' => $logs->hasPages(), 'pages' => $pages],
        ];
    }

    private function skills(array $data): array
    {
        $clan = $data['clan'];

        return [
            'kind' => 'skills', 'name' => $data['hall']->name, 'url' => route('clan_skill_hall', $data['hall']->id),
            'clanName' => $clan->name, 'clanLevel' => $clan->lvl, 'points' => $clan->points, 'money' => $data['user']->money,
            'canLearn' => $data['canLearn'],
            'skills' => $data['definitions']->map(function ($definition) use ($data, $clan): array {
                $level = $data['learnedMap'][$definition->id] ?? 0;
                $maxed = $level >= $definition->max_level;
                $next = $maxed ? null : $definition->levels->firstWhere('level', $level + 1);
                $current = $level > 0 ? $definition->levels->firstWhere('level', $level) : null;
                $magic = $current?->magicSkill ?? $next?->magicSkill;
                $icon = $magic?->image ?: $definition->icon ?: asset('img/icon/qst_default_start_new_m.gif');
                $requirements = $next?->itemRequirements ?? collect();
                if ($requirements->isEmpty() && $next?->share_item_id) {
                    $requirements = collect([(object) ['share_item_id' => $next->share_item_id, 'count' => $next->share_item_count ?? 1, 'shareItem' => $next->stoneItem]]);
                }
                $items = $requirements->map(fn ($req) => [
                    'id' => $req->share_item_id, 'name' => $req->shareItem?->name ?? 'Предмет',
                    'image' => $req->shareItem?->image ?? asset('img/bg/empty_slot.gif'),
                    'count' => $req->count, 'have' => $data['backpackShareItemCounts']->get($req->share_item_id, 0),
                ])->values();
                $hasLevel = $next && $clan->lvl >= $next->required_clan_level;
                $hasPoints = $next && $clan->points >= $next->required_bonus_points;
                $hasMoney = $next && $data['user']->money >= $next->required_money;

                return [
                    'id' => $definition->id, 'name' => $definition->name, 'description' => $definition->description,
                    'level' => $level, 'maxLevel' => $definition->max_level, 'maxed' => $maxed,
                    'icon' => $icon, 'iconAlt' => $magic?->name ?? $definition->name,
                    'magic' => $magic ? [
                        'name' => $magic->name, 'description' => strip_tags((string) $magic->description),
                        'url' => route('magic_skill.info', $magic->id), 'passive' => (bool) $magic->is_passive,
                        'meta' => array_merge([
                            ['label' => 'Тип', 'value' => $magic->is_passive ? 'Пассивный навык' : 'Активный навык'],
                            ['label' => 'Уровень', 'value' => $magic->level],
                        ], array_map(fn ($effect) => ['label' => 'Бонус', 'value' => $this->effect($effect)], $magic->effects ?? [])),
                    ] : null,
                    'effects' => array_map($this->effect(...), $next?->magicSkill?->effects ?? []),
                    'next' => $next ? ['level' => $next->required_clan_level, 'points' => $next->required_bonus_points, 'money' => $next->required_money] : null,
                    'items' => $items->all(), 'hasLevel' => (bool) $hasLevel, 'hasPoints' => (bool) $hasPoints, 'hasMoney' => (bool) $hasMoney,
                    'canLearn' => $next && $hasLevel && $hasPoints && $hasMoney && $items->every(fn ($item) => $item['have'] >= $item['count']),
                    'learnUrl' => route('clan_skill_hall.learn', ['id' => $data['hall']->id, 'skillId' => $definition->id]),
                ];
            })->values()->all(),
        ];
    }

    private function effect(array $effect): string
    {
        return sprintf('+%s%s %s', $effect['value'] ?? 0, ! empty($effect['is_percent']) ? '%' : '', PassiveBonusStatType::tryFrom($effect['type'] ?? '')?->label() ?? ($effect['type'] ?? ''));
    }

    private function player(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }
        $clan = $user->clanMembership?->clan;

        return [
            'id' => $user->id, 'name' => $user->name, 'level' => $user->player?->lvl ?? '?',
            'url' => route('info.user', $user->id), 'me' => auth()->id() === $user->id,
            'clan' => $clan?->icon ? ['name' => $clan->name, 'url' => route('clan.public', $clan->id), 'icon' => Storage::disk('public')->url($clan->icon)] : null,
        ];
    }

    private function boss(array $data): array
    {
        $dungeon = $data['dungeon'];
        $run = $data['run'];
        $current = $data['currentState'];
        $monster = $data['bossMonster'];
        $boss = $current?->bossInstance;
        $receipts = $data['rewardReceipts']->groupBy('clan_boss_run_stage_id')->map(fn ($group) => [
            'number' => $group->first()->stageState?->stage?->number ?? '—', 'bossName' => $group->first()->bossName(),
            'rows' => $group->map(fn ($receipt) => [
                'id' => $receipt->id, 'player' => $this->player($receipt->user), 'name' => $receipt->recipient_name,
                'type' => $receipt->recipient_type, 'me' => $receipt->user_id === auth()->id(),
                'reason' => $receipt->reason === 'boss_killed' ? __('Босс повержен') : __('Поход завершён по времени'),
                'date' => $receipt->created_at->format('d.m.Y H:i'),
                'rewards' => array_map(function ($entry): array {
                    if ($entry['type'] === 'item') {
                        return [
                            'type' => 'item', 'name' => ($entry['item_name'][app()->getLocale()] ?? '') ?: ($entry['item_name']['ru'] ?? __('Предмет удалён')),
                            'url' => route('items.info.share', $entry['item_id']), 'amount' => $entry['amount'],
                            'color' => ItemRarity::tryFrom($entry['rarity'] ?? '')?->color() ?? '#666',
                        ];
                    }
                    $label = match ($entry['type']) {
                        'gold' => ':amount монет', 'diamond' => ':amount бриллиантов',
                        'experience' => ':amount опыта', 'clan_experience' => ':amount опыта клана', default => '',
                    };

                    return ['type' => $entry['type'], 'label' => __($label, ['amount' => format_money($entry['amount'], $entry['type'] === 'clan_experience' ? 2 : 0)])];
                }, $receipt->rewards),
            ])->values()->all(),
        ])->values()->all();

        return [
            'kind' => 'boss', 'name' => $data['structure']->name, 'image' => $data['structure']->image,
            'url' => route('clan_boss', $data['structure']->id), 'openUrl' => route('clan_boss.open', $data['structure']->id),
            'attackUrl' => route('clan_boss.attack', $data['structure']->id),
            'dungeon' => $dungeon ? [
                'duration' => $dungeon->time_limit_seconds !== null ? format_game_duration((int) $dungeon->time_limit_seconds) : 'без ограничения',
                'minLevel' => $dungeon->min_level, 'needsKey' => $dungeon->entry_share_item_id !== null,
                'batchSize' => $dungeon->clan_boss_hit_batch_size, 'cooldownHours' => (int) ($dungeon->clan_boss_hit_batch_cooldown_seconds / 3600),
            ] : null,
            'hasClan' => $data['clan'] !== null, 'clanName' => $data['clan']?->name,
            'run' => $run ? ['stageNumber' => $run->currentStage?->number ?? '—', 'expiresAt' => $run->expires_at?->timestamp] : null,
            'boss' => $boss && $monster ? [
                'name' => $monster->name, 'hp' => max(0, (int) $boss->hp_now), 'maxHp' => max(1, (int) $current->hp_max),
                'phase' => $boss->current_phase ?? 1, 'active' => $current->isActive(),
            ] : null,
            'hitsLeft' => $data['hitsLeft'], 'availableAt' => $data['personalAvailableAt']?->timestamp,
            'myDamage' => $data['myContribution']?->damage ?? 0, 'myHits' => $data['myContribution']?->hits ?? 0,
            'myRunDamage' => $data['myRunContribution']['damage'] ?? 0, 'myRunHits' => $data['myRunContribution']['hits'] ?? 0,
            'hasContribution' => $data['myContribution'] !== null || $data['myRunContribution'] !== null,
            'canOpen' => $data['canOpen'], 'canLeadOpen' => $data['canLeadOpen'], 'canAttack' => $data['canAttack'],
            'onLocation' => $data['onLocation'], 'meetsLevel' => $data['meetsLevel'],
            'rating' => array_map(fn ($row) => ['player' => $this->player($row['user']), 'damage' => $row['damage'], 'hits' => $row['hits'], 'rewarded' => (bool) $row['rewarded']], $data['rating']),
            'stages' => $data['stages']->map(function ($stage) use ($data): array {
                $monster = $stage->monsters->first()?->monster;
                $state = $data['stageStates']->get($stage->id);
                $duration = $state?->killDurationSeconds();

                return [
                    'id' => $stage->id, 'number' => $stage->number, 'name' => $stage->name, 'level' => $monster?->lvl ?? '—',
                    'url' => $monster ? route('info.monster.catalog', $monster->id) : null, 'status' => $state?->status,
                    'duration' => $duration !== null ? CarbonInterval::seconds($duration)->cascade()->locale(app()->getLocale())->forHumans(['parts' => 3]) : '—',
                ];
            })->values()->all(),
            'receipts' => $receipts,
        ];
    }
}
