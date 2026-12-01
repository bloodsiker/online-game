<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\ViewData;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossRun;
use App\Modules\Dungeon\Infrastructure\Persistence\Models\ClanBossRunStage;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Share\Domain\Enums\ItemRarity;
use Carbon\CarbonInterval;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class ClanBossViewData
{
    public function build(array $data, int $userId): array
    {
        $run = $data['run'];
        $archived = $data['archivedRun'];
        $state = $data['currentState'];
        $boss = $state?->bossInstance;
        $slides = [];

        if ($boss !== null) {
            foreach ($data['previousBosses'] as $previous) {
                $slides[] = $this->monster($previous->bossInstance?->monster, $previous->stage?->name ?? __('Босс')) + [
                    'stage' => $previous->stage?->number, 'state' => 'defeated', 'duration' => $this->duration($previous),
                ];
            }
            $slides[] = $this->monster($boss->monster, __('Клановый босс')) + [
                'stage' => $state->stage?->number ?? $run?->currentStage?->number, 'state' => 'active',
            ];
            foreach ($data['upcomingBosses'] as $upcoming) {
                $slides[] = $this->monster($upcoming->monster, __('Босс')) + ['stage' => $upcoming->stage?->number, 'state' => 'upcoming'];
            }
        }

        $archive = $data['archiveRuns'];

        return [
            'run' => $run && ! $archived ? [
                'name' => $run->dungeon?->name ?? '—', 'stage' => $run->currentStage?->number,
                'expiresAt' => $run->expires_at?->timestamp,
                'batchAt' => $data['personalAvailableAt']?->timestamp,
                'hitsLeft' => $data['hitsLeft'],
                'batchSize' => $run->dungeon?->clan_boss_hit_batch_size,
                'bossName' => $boss?->monster?->name ?? __('Клановый босс'),
                'hp' => $boss ? max(0, (int) $boss->hp_now) : null,
                'maxHp' => $boss ? max(1, (int) $state->hp_max) : null,
                'slides' => $slides,
                'activeIndex' => $data['previousBosses']->count(),
                'damage' => $this->damage($data['damageRows'], $userId),
                'rewards' => $this->receipts($data['rewardReceipts'] ?? collect(), $userId),
            ] : null,
            'archived' => $archived ? $this->archiveEntry($archived) + [
                'heading' => __('Результаты похода').' #'.$archived->id,
                'result' => $archived->status === ClanBossRun::STATUS_COMPLETED ? __('Все боссы повержены') : __('Время похода вышло'),
                'stages' => $data['archivedStages']->map(fn (ClanBossRunStage $stage) => [
                    ...$this->monster($stage->bossInstance?->monster, $stage->stage?->name ?? '—'),
                    'id' => $stage->id, 'stage' => $stage->stage?->number,
                    'killed' => $stage->status === ClanBossRunStage::STATUS_KILLED,
                    'result' => __(match ($stage->status) {
                        ClanBossRunStage::STATUS_KILLED => 'Побеждён',
                        ClanBossRunStage::STATUS_SKIPPED => 'Пропущен по времени этапа',
                        default => 'Время похода вышло',
                    }),
                    'damage' => format_money((int) $data['archivedStageDamage']->get($stage->dungeon_stage_id, 0)),
                    'killedAt' => $stage->killed_at?->format('d.m.Y H:i') ?? '—',
                    'duration' => $this->duration($stage),
                ])->values(),
                'damage' => $this->damage($data['archivedDamageRows'], $userId),
                'rewards' => $this->receipts($data['archivedRewardReceipts'] ?? collect(), $userId),
            ] : null,
            'history' => $archive->getCollection()->map($this->archiveEntry(...))->values(),
            'pagination' => ClanPage::pagination($archive),
        ];
    }

    private function monster(?Monster $monster, string $fallback): array
    {
        $image = $monster?->image;

        return [
            'name' => $monster?->name ?? $fallback,
            'url' => $monster?->id ? route('info.monster.catalog', $monster->id) : null,
            'image' => $image
                ? (Str::startsWith($image, ['http://', 'https://']) ? $image : asset(ltrim($image, '/')))
                : 'https://fun-dwar.com/images/data/bots/skelet.jpg',
        ];
    }

    private function duration(ClanBossRunStage $stage): ?string
    {
        $seconds = $stage->killDurationSeconds();

        return $seconds !== null ? CarbonInterval::seconds($seconds)->cascade()->locale(app()->getLocale())->forHumans(['parts' => 3]) : null;
    }

    private function damage(Collection $rows, int $userId): array
    {
        return $rows->map(fn ($row) => [
            'player' => $row['user'] ? ClanPage::player($row['user']) : null,
            'self' => $userId === $row['user']?->id,
            'damage' => format_money($row['damage']),
            'hits' => $row['hits'],
            'rewarded' => $row['rewarded'] ?? false,
        ])->values()->all();
    }

    private function receipts(Collection $receipts, int $userId): array
    {
        return $receipts->groupBy('clan_boss_run_stage_id')->map(function ($group, $id) use ($userId): array {
            $first = $group->first();

            return [
                'id' => $id, 'stage' => $first->stageState?->stage?->number, 'boss' => $first->bossName(),
                'rows' => $group->map(fn ($receipt) => [
                    'id' => $receipt->id,
                    'player' => $receipt->recipient_type === 'player' && $receipt->user
                        ? ClanPage::player($receipt->user, $receipt->user->clanMembership?->clan) : null,
                    'label' => $receipt->recipient_type === 'clan' ? __('Клан').' «'.$receipt->recipient_name.'»' : $receipt->recipient_name,
                    'self' => $receipt->user_id === $userId,
                    'reason' => $receipt->reason === 'boss_killed' ? __('Босс повержен') : __('Поход завершён по времени'),
                    'date' => $receipt->created_at->format('d.m.Y H:i'),
                    'rewards' => collect($receipt->rewards)->map(fn ($entry) => $this->reward($entry, $receipt->recipient_type === 'clan'))
                        ->filter()->values(),
                ])->values(),
            ];
        })->values()->all();
    }

    private function reward(array $entry, bool $forClan): ?array
    {
        $amount = format_money($entry['amount'], $entry['type'] === 'clan_experience' ? 2 : 0);

        return match ($entry['type']) {
            'gold' => ['label' => __(':amount монет', compact('amount'))],
            'diamond' => ['label' => __(':amount бриллиантов', compact('amount'))],
            'experience' => ['label' => __(':amount опыта', compact('amount'))],
            'clan_experience' => ['label' => __(':amount опыта клана', compact('amount'))],
            'item' => [
                'label' => ($entry['item_name'][app()->getLocale()] ?? '') ?: ($entry['item_name']['ru'] ?? __('Предмет удалён')),
                'url' => route('items.info.share', $entry['item_id']),
                'color' => ItemRarity::tryFrom($entry['rarity'] ?? '')?->color() ?? '#666',
                'count' => $entry['amount'], 'warehouse' => $forClan,
            ],
            default => null,
        };
    }

    private function archiveEntry(ClanBossRun $run): array
    {
        $completed = $run->status === ClanBossRun::STATUS_COMPLETED;

        return [
            'id' => $run->id,
            'name' => $run->dungeon?->name ?? __('Данж удалён'),
            'started' => $run->started_at?->format('d.m.Y H:i') ?? '—',
            'finished' => $run->finished_at?->format('d.m.Y H:i') ?? '—',
            'completed' => $completed,
            'status' => $completed ? __('Победа') : __('Время вышло'),
            'url' => route('clan.boss', ['run' => $run->id]),
        ];
    }
}
