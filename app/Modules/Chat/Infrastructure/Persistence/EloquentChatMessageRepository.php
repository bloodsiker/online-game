<?php

declare(strict_types=1);

namespace App\Modules\Chat\Infrastructure\Persistence;

use App\Modules\Chat\Application\Jobs\BroadcastChatMessageExpiration;
use App\Modules\Chat\Domain\ChatMessageLifetime;
use App\Modules\Chat\Domain\Enums\ChatChannel;
use App\Modules\Chat\Domain\Enums\ChatMessageType;
use App\Modules\Chat\Domain\Events\ChatMessageCreated;
use App\Modules\Chat\Domain\Models\ChatMessage;
use App\Modules\Chat\Domain\Repositories\ChatMessageRepositoryInterface;
use App\Modules\Friend\Domain\Contracts\FriendRelationshipRepository;
use App\Modules\Party\Domain\Contracts\PartyRepositoryInterface;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentChatMessageRepository implements ChatMessageRepositoryInterface
{
    public function __construct(
        private readonly FriendRelationshipRepository $friendRelationshipRepository,
        private readonly PartyRepositoryInterface $partyRepository,
    ) {}

    public function create(array $data): ChatMessage
    {
        $message = ChatMessage::create($data);
        ChatMessageCreated::dispatch($message);
        $this->scheduleExpirationBroadcast($message);

        return $message;
    }

    public function paginatePlayerMessages(int $perPage): LengthAwarePaginator
    {
        return ChatMessage::query()
            ->with([
                'sender' => fn ($query) => $query->without('player')->select('id', 'name'),
                'target' => fn ($query) => $query->without('player')->select('id', 'name'),
                'clan' => fn ($query) => $query->without('owner')->select('id', 'name'),
            ])
            ->whereNotNull('user_id')
            ->whereIn('channel', [ChatChannel::Main->value, ChatChannel::Clan->value, ChatChannel::Private->value])
            ->whereIn('type', [ChatMessageType::Message->value, ChatMessageType::Mention->value, ChatMessageType::Private->value])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    private function scheduleExpirationBroadcast(ChatMessage $message): void
    {
        $expiresAt = match (true) {
            $message->type === ChatMessageType::Appearance => $message->created_at->copy()->addMinutes(ChatMessageLifetime::APPEARANCE_MINUTES),
            $message->type === ChatMessageType::Rand => $message->created_at->copy()->addMinutes(ChatMessageLifetime::RAND_MINUTES),
            $message->channel === ChatChannel::Clan && $message->type === ChatMessageType::ClanBoss => $message->created_at->copy()->addMinutes(ChatMessageLifetime::CLAN_SYSTEM_MINUTES),
            $message->channel === ChatChannel::System && $message->type !== ChatMessageType::News => $message->created_at->copy()->addMinutes(ChatMessageLifetime::SYSTEM_MINUTES),
            $message->channel === ChatChannel::Private => $message->created_at->copy()->addMinutes(ChatMessageLifetime::PERSONAL_MINUTES),
            $message->channel === ChatChannel::Main && $message->target_user_id !== null => $message->created_at->copy()->addMinutes(ChatMessageLifetime::PERSONAL_MINUTES),
            default => null,
        };

        if ($expiresAt === null) {
            return;
        }

        BroadcastChatMessageExpiration::dispatch((int) $message->id)
            ->delay($expiresAt)
            ->afterCommit();
    }

    /** @return ChatMessage[] */
    public function getForChannel(
        User $user,
        ChatChannel $channel,
        ?int $afterId,
        int $limit,
    ): array {
        $query = ChatMessage::query()->with(
            'sender.clanMembership.clan',
            'sender.player',
            'target.clanMembership.clan',
            'target.player',
        );
        $this->applyChannelFilter($query, $user, $channel);

        if ($afterId) {
            return $query->where('id', '>', $afterId)
                ->orderBy('id', 'asc')
                ->limit($limit)
                ->get()
                ->all();
        }

        return $query->orderBy('id', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values()
            ->all();
    }

    public function filterValidIds(User $user, ChatChannel $channel, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $query = ChatMessage::query()->whereIn('id', $ids);
        $this->applyChannelFilter($query, $user, $channel);

        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function getIgnoredUserIds(User $user): array
    {
        return $this->friendRelationshipRepository->getIgnoredUserIdsByPlayerId((int) $user->player_id);
    }

    private function applyChannelFilter(Builder $query, User $user, ChatChannel $channel): void
    {
        $ignoredIds = $this->getIgnoredUserIds($user);
        $tenMinutesAgo = Carbon::now()->subMinutes(ChatMessageLifetime::PERSONAL_MINUTES);
        $thirtyMinutesAgo = Carbon::now()->subMinutes(ChatMessageLifetime::SYSTEM_MINUTES);

        $privateClause = function ($q) use ($user, $ignoredIds, $tenMinutesAgo) {
            $q->where('channel', ChatChannel::Private->value)
                ->where('created_at', '>=', $tenMinutesAgo)
                ->where(fn ($q2) => $q2->where('user_id', $user->id)->orWhere('target_user_id', $user->id));
            if ($ignoredIds) {
                $q->where(fn ($q2) => $q2->whereNull('user_id')->orWhereNotIn('user_id', $ignoredIds));
            }
        };

        $privateFullClause = function ($q) use ($user, $ignoredIds) {
            $q->where('channel', ChatChannel::Private->value)
                ->where(fn ($q2) => $q2->where('user_id', $user->id)->orWhere('target_user_id', $user->id));
            if ($ignoredIds) {
                $q->where(fn ($q2) => $q2->whereNull('user_id')->orWhereNotIn('user_id', $ignoredIds));
            }
        };

        $systemClause = fn ($q) => $q->where('channel', ChatChannel::System->value)
            ->where(fn ($systemQuery) => $systemQuery
                ->where('created_at', '>=', $thirtyMinutesAgo)
                ->orWhere('type', ChatMessageType::News->value)
                ->orWhere(fn ($appearance) => $appearance->where('type', ChatMessageType::Appearance->value)
                    ->where('created_at', '>', Carbon::now()->subMinutes(ChatMessageLifetime::APPEARANCE_MINUTES))));
        $activeClanId = $user->clanMembership?->clan?->hasPaidTax() === true ? $user->clanMembership->clan_id : null;
        $clanNoticeClause = fn ($q) => $q
            ->where('clan_id', $activeClanId)
            ->whereNotNull('clan_id')
            ->where('channel', ChatChannel::Clan->value)
            ->where('type', ChatMessageType::ClanBoss->value)
            ->where('created_at', '>=', Carbon::now()->subMinutes(ChatMessageLifetime::CLAN_SYSTEM_MINUTES));

        // Обычные сообщения клана видны и в основном чате (с цветом клана). Клановые уведомления — отдельно, через $clanNoticeClause.
        $clanChatClause = function ($q) use ($activeClanId, $ignoredIds) {
            $q->where('channel', ChatChannel::Clan->value)
                ->where('clan_id', $activeClanId)
                ->whereNotNull('clan_id')
                ->where('type', '!=', ChatMessageType::ClanBoss->value);
            if ($ignoredIds) {
                $q->where(fn ($q2) => $q2->whereNull('user_id')->orWhereNotIn('user_id', $ignoredIds));
            }
        };

        match ($channel) {
            ChatChannel::Main => $query->where(fn ($q) => $q
                ->where(function ($q2) use ($ignoredIds) {
                    $q2->where('channel', ChatChannel::Main->value)->whereNull('target_user_id');
                    if ($ignoredIds) {
                        $q2->where(fn ($q3) => $q3->whereNull('user_id')->orWhereNotIn('user_id', $ignoredIds));
                    }
                })
                ->orWhere(fn ($q2) => $q2
                    ->where('channel', ChatChannel::Main->value)
                    ->where('target_user_id', $user->id)
                    ->whereIn('type', [
                        ChatMessageType::Information->value,
                        ChatMessageType::PartyInvite->value,
                        ChatMessageType::PartyNotice->value,
                        ChatMessageType::ClanInvite->value,
                        ChatMessageType::PlayerTradeInvite->value,
                        ChatMessageType::Quest->value,
                        ChatMessageType::QuestItem->value,
                        ChatMessageType::Loot->value,
                    ])
                    ->where('created_at', '>=', Carbon::now()->subMinutes(ChatMessageLifetime::PERSONAL_MINUTES))
                )
                ->orWhere($clanNoticeClause)
                ->orWhere($clanChatClause)
                ->orWhere($privateClause)
                ->orWhere($systemClause)
            ),

            ChatChannel::Location => $query->where(fn ($q) => $q
                ->where(function ($q2) use ($ignoredIds, $user) {
                    $mapId = $user->currentLocation?->map_id;
                    $q2->where('channel', ChatChannel::Location->value)->where('map_id', $mapId);
                    if ($ignoredIds) {
                        $q2->whereNotIn('user_id', $ignoredIds);
                    }
                })
                ->orWhere($privateClause)
                ->orWhere($systemClause)
            ),

            ChatChannel::Trade => $query->where(fn ($q) => $q
                ->where(function ($q2) use ($ignoredIds) {
                    $q2->where('channel', ChatChannel::Trade->value);
                    if ($ignoredIds) {
                        $q2->whereNotIn('user_id', $ignoredIds);
                    }
                })
                ->orWhere($privateClause)
                ->orWhere($systemClause)
            ),

            ChatChannel::Clan => $query->where(fn ($q) => $q
                ->where(function ($q2) use ($ignoredIds, $user) {
                    $clanId = $user->clanMembership?->clan_id;
                    $q2->where('channel', ChatChannel::Clan->value)->where('clan_id', $clanId);
                    $q2->where(fn ($q3) => $q3
                        ->where('type', '!=', ChatMessageType::ClanBoss->value)
                        ->orWhere('created_at', '>=', Carbon::now()->subMinutes(ChatMessageLifetime::CLAN_SYSTEM_MINUTES)));
                    if ($ignoredIds) {
                        $q2->whereNotIn('user_id', $ignoredIds);
                    }
                })
                ->orWhere($privateClause)
                ->orWhere(function ($q2) use ($systemClause) {
                    $systemClause($q2);
                    $q2->where('type', '!=', ChatMessageType::ClanBoss->value);
                })
            ),

            ChatChannel::Party => $this->applyPartyChannelFilter($query, $user),

            ChatChannel::Private => $query->where(fn ($q) => $q
                ->where($privateFullClause)
                ->orWhere($systemClause)
            ),

            ChatChannel::System => $query->where('channel', ChatChannel::System->value),
        };

        // Apply the appearance lifetime even when the system channel itself is requested.
        $query->where(fn ($q) => $q->where('type', '!=', ChatMessageType::Appearance->value)
            ->orWhere('created_at', '>', Carbon::now()->subMinutes(ChatMessageLifetime::APPEARANCE_MINUTES)));

        // Результат /rand не показываем старше 10 минут (и при подгрузке истории, и при проверке id на клиенте).
        $query->where(fn ($q) => $q
            ->where('type', '!=', ChatMessageType::Rand->value)
            ->orWhere('created_at', '>=', Carbon::now()->subMinutes(ChatMessageLifetime::RAND_MINUTES)));
    }

    private function applyPartyChannelFilter(Builder $query, User $user): Builder
    {
        $party = $this->partyRepository->findActiveByUser((int) $user->id);

        if ($party === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('channel', ChatChannel::Party->value)
            ->where('party_id', $party->id);
    }
}
