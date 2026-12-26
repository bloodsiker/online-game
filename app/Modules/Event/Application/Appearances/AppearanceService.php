<?php

declare(strict_types=1);

namespace App\Modules\Event\Application\Appearances;

use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Chat\Domain\Enums\ChatMessageType;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceEvent;
use App\Modules\Event\Infrastructure\Persistence\Models\AppearanceRun;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemOnLocation;
use App\Modules\Location\Infrastructure\Persistence\Models\Location;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Monster\Infrastructure\Persistence\Models\Monster;
use App\Modules\Monster\Infrastructure\Persistence\Models\MonsterOnLocation;
use App\Modules\Share\Infrastructure\Persistence\Models\ShareItem;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AppearanceService
{
    public function __construct(
        private readonly AppearanceSchedule $schedule,
        private readonly AppearanceAnnouncement $announcement,
        private readonly ChatService $chat,
    ) {}

    public function start(int $eventId): AppearanceRun
    {
        return DB::transaction(function () use ($eventId): AppearanceRun {
            $event = AppearanceEvent::whereKey($eventId)->lockForUpdate()->firstOrFail();
            $this->require(! AppearanceRun::where('appearance_event_id', $eventId)->where('status', 'active')->exists(), 'Это событие уже запущено.');
            $map = Map::whereIn('id', $event->map_ids)->whereHas('locations', fn ($q) => $q->whereNull('dungeon_id')->where('is_locked', false))->inRandomOrder()->first();
            $this->require($map !== null, 'На выбранных картах нет доступных локаций вне подземелий.');
            $location = Location::where('map_id', $map->id)->whereNull('dungeon_id')->where('is_locked', false)->inRandomOrder()->firstOrFail();
            $pool = $event->poolEntries()->where('weight', '>', 0)->get();
            $messages = $event->messageVariants()->get()->groupBy('phase')->map(fn ($rows) => $rows->pluck('text')->all())->all();
            foreach (['start', 'success', 'expired'] as $phase) {
                $this->require(! empty($messages[$phase]), 'Добавьте хотя бы один вариант сообщения для каждого этапа.');
            }
            $this->require($pool->isNotEmpty(), 'Пул события пуст.');
            $roll = random_int(1, $pool->sum('weight'));
            foreach ($pool as $chosen) {
                $roll -= $chosen->weight;
                if ($roll <= 0) {
                    break;
                }
            }
            $target = $event->type === 'item' ? ShareItem::findOrFail($chosen->share_item_id) : Monster::findOrFail($chosen->monster_id);
            $entry = [
                'id' => $target->id,
                'quantity' => $event->type === 'item' ? random_int($chosen->quantity, $chosen->quantity_max ?? $chosen->quantity) : 1,
                'weight' => $chosen->weight,
            ];
            $snapshot = ['messages' => $messages, 'entry' => $entry, 'territory' => $map->getTranslations('name'), 'target' => $target->getTranslations('name')];
            if ($event->type === 'item') {
                $snapshot['target_rarity'] = $target->rarity?->value ?? 'common';
            }
            $run = AppearanceRun::create(['appearance_event_id' => $event->id, 'type' => $event->type, 'status' => 'active',
                'map_id' => $map->id, 'location_id' => $location->id, 'snapshot' => $snapshot, 'expires_at' => now()->addMinutes($event->duration_minutes)]);
            if ($event->type === 'item') {
                $item = Item::create(['share_item_id' => $target->id]);
                $slot = new ItemOnLocation;
                $slot->item_id = $item->id;
                $slot->location_id = $location->id;
                $slot->count = $entry['quantity'];
                $slot->appearance_run_id = $run->id;
                // Lifecycle service owns expiry; generic item cleanup must not bypass its announcement.
                $slot->save();
            } else {
                $spawn = new MonsterOnLocation;
                $spawn->fill(['monster_id' => $target->id, 'location_id' => $location->id, 'hp_now' => $target->hp,
                    'hp_max' => $target->hp, 'active' => 1, 'is_drop_money' => 0, 'current_phase' => 1]);
                $spawn->appearance_run_id = $run->id;
                $spawn->save();
            }
            $event->next_start_at = null;
            $event->auto_start_error = null;
            $event->save();
            $this->announce($run, 'start');

            return $run;
        }, attempts: 3);
    }

    /** Caller owns the item slot lock; success and delivery commit together. */
    public function found(ItemOnLocation $slot, User $user): void
    {
        if ($slot->appearance_run_id === null) {
            return;
        }
        $run = AppearanceRun::whereKey($slot->appearance_run_id)->lockForUpdate()->firstOrFail();
        $this->require($run->status === 'active' && $run->expires_at->isFuture(), 'Время поиска предмета истекло.');
        $run->status = 'found';
        $run->finished_at = now();
        $snapshot = $run->snapshot;
        $snapshot['finder_user_id'] = (int) $user->id;
        $run->snapshot = $snapshot;
        $run->save();
        $user->loadMissing('profile');
        $this->announce($run, 'success', $user->name, [$this->announcement->member($user)], $user->profile?->sex);
        $this->scheduleAfterCompletion($run);
    }

    /** Caller owns the monster lock inside its combat transaction. */
    public function killed(MonsterOnLocation $spawn, int $battleId): void
    {
        if ($spawn->appearance_run_id === null) {
            return;
        }
        $run = AppearanceRun::whereKey($spawn->appearance_run_id)->lockForUpdate()->firstOrFail();
        if ($run->status !== 'active') {
            return;
        }
        $ids = DB::table('battle_monster_damage')->where('location_monster_id', $spawn->id)->where('damage', '>', 0)->distinct()->pluck('user_id');
        $players = User::without('player')->with([
            'player' => static fn ($query) => $query->without('race'),
            'clanMembership.clan' => static fn ($query) => $query->without('owner'),
        ])->whereIn('id', $ids)->orderBy('id')->get();
        $members = [];
        foreach ($players as $participant) {
            if ($members !== []) {
                $members[] = ', ';
            }
            $members[] = $this->announcement->member($participant);
        }
        $snapshot = $run->snapshot;
        $snapshot['battle_id'] = $battleId;
        $snapshot['participant_ids'] = $ids->all();
        $run->snapshot = $snapshot;
        $run->status = 'killed';
        $run->finished_at = now();
        $run->save();
        if (! $spawn->monster?->mute_defeat_announcement) {
            $this->announce($run, 'success', $players->pluck('name')->implode(', '), $members);
        }
        $this->scheduleAfterCompletion($run);
    }

    public function expireDue(): int
    {
        $count = 0;
        AppearanceRun::where('status', 'active')->where('expires_at', '<=', now())->orderBy('id')->chunkById(100, function ($runs) use (&$count): void {
            foreach ($runs as $candidate) {
                $count += DB::transaction(function () use ($candidate): int {
                    // Same order as pickup/combat: spawn, then run. Never lock users here.
                    $slot = ItemOnLocation::where('appearance_run_id', $candidate->id)->lockForUpdate()->first();
                    $spawn = MonsterOnLocation::where('appearance_run_id', $candidate->id)->lockForUpdate()->first();
                    $run = AppearanceRun::whereKey($candidate->id)->lockForUpdate()->first();
                    if ($run === null || $run->status !== 'active' || $run->expires_at->isFuture()) {
                        return 0;
                    }
                    if ($spawn !== null && DB::table('battle_details')->where('location_monster_id', $spawn->id)
                        ->where('status', 1)->whereExists(fn ($q) => $q->selectRaw('1')->from('battles')->whereColumn('battles.id', 'battle_details.battle_id')->where('battles.status', 1))->exists()) {
                        return 0;
                    }
                    if ($slot !== null) {
                        $itemId = $slot->item_id;
                        $slot->delete();
                        if (! DB::table('backpacks')->where('item_id', $itemId)->exists()) {
                            Item::whereKey($itemId)->delete();
                        }
                    }
                    if ($spawn !== null) {
                        $spawn->update(['active' => 0]);
                    }
                    $run->update(['status' => 'expired', 'finished_at' => now()]);
                    $this->announce($run, 'expired');
                    $this->scheduleAfterCompletion($run);

                    return 1;
                }, attempts: 3);
            }
        });

        return $count;
    }

    /** Current settings apply to the next run, including changes made during a running event. */
    private function scheduleAfterCompletion(AppearanceRun $run): void
    {
        $event = AppearanceEvent::whereKey($run->appearance_event_id)->lockForUpdate()->firstOrFail();
        $this->schedule->plan($event, $run->finished_at);
    }

    public function startDue(): int
    {
        $started = 0;
        AppearanceEvent::where('auto_start_enabled', true)->where('next_start_at', '<=', now())
            ->orderBy('id')->chunkById(100, function ($events) use (&$started): void {
                foreach ($events as $candidate) {
                    try {
                        $started += DB::transaction(function () use ($candidate): int {
                            $event = AppearanceEvent::whereKey($candidate->id)->lockForUpdate()->first();
                            if ($event === null || ! $event->auto_start_enabled || $event->next_start_at === null || $event->next_start_at->isFuture()) {
                                return 0;
                            }
                            if (AppearanceRun::where('appearance_event_id', $event->id)->where('status', 'active')->exists()) {
                                $event->next_start_at = null;
                                $event->save();

                                return 0;
                            }
                            // start() uses the same event lock; repeated worker invocations recheck the date above.
                            $this->start((int) $event->id);

                            return 1;
                        }, attempts: 3);
                    } catch (ValidationException $exception) {
                        // A bad template must not stop other events or consume its planned date.
                        AppearanceEvent::whereKey($candidate->id)->where('auto_start_enabled', true)
                            ->where('next_start_at', $candidate->next_start_at)
                            ->update(['auto_start_error' => implode(' ', array_merge(...array_values($exception->errors())))]);
                    }
                }
            });

        return $started;
    }

    public function tick(): string
    {
        $expired = $this->expireDue();
        $started = $this->startDue();

        return sprintf('Завершено появлений: %d. Запущено: %d.', $expired, $started);
    }

    private function announce(AppearanceRun $run, string $phase, string $player = '', ?array $members = null, ?string $playerSex = null): void
    {
        $variants = $run->snapshot['messages'][$phase];
        $index = random_int(0, count($variants) - 1);
        $variant = $variants[$index];
        if ($run->type === 'item' && $phase === 'success') {
            $variant = AppearancePlayerGrammar::normalizeItemSuccess($variant);
        }
        $translations = [];
        foreach (['ru', 'uk'] as $locale) {
            $snapshot = $run->snapshot;
            $targetName = $snapshot['target'][$locale] ?? $snapshot['target']['ru'] ?? '';
            $quantity = (int) ($snapshot['entry']['quantity'] ?? 1);
            if ($run->type === 'item' && $quantity > 1) {
                $targetName .= ' ('.$quantity.' шт.)';
            }
            $translations[$locale] = strtr($variant[$locale], [
                ':territory' => $snapshot['territory'][$locale] ?? $snapshot['territory']['ru'] ?? '',
                ':item' => $targetName,
                ':monster' => $snapshot['target'][$locale] ?? $snapshot['target']['ru'] ?? '',
                ':players' => $player, ':player' => $player,
                ...AppearancePlayerGrammar::tokens($playerSex, $locale),
            ]);
        }
        $announcements = $run->announcements ?? [];
        $announcements[$phase] = ['variant' => $index, 'text' => $translations];
        $run->announcements = $announcements;
        $run->save();
        $this->chat->sendSystem($this->announcement->build($run, $variant, $player, $members, $playerSex), type: ChatMessageType::Appearance);
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['appearance' => $message]);
        }
    }
}
