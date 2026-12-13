<?php

use App\Modules\Battle\Infrastructure\Persistence\Models\BattleDetail;
use App\Modules\Interface\Application\Services\OnlineLocationScope;
use App\Modules\Party\Infrastructure\Persistence\Models\PartyMember;
use App\Modules\PlayerTrade\Infrastructure\Persistence\Models\PlayerTradeSession;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Storage;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('battle.{battleId}', function ($user, $battleId) {
    return BattleDetail::query()
        ->where('battle_id', (int) $battleId)
        ->where('user_id', $user->id)
        ->exists();
});

Broadcast::channel('player.{playerId}', function ($user, $playerId) {
    return (int) $user->player_id === (int) $playerId;
});

Broadcast::channel('player-trade.{uuid}', function ($user, $uuid) {
    return PlayerTradeSession::query()
        ->where('uuid', $uuid)
        ->where(fn ($query) => $query->where('initiator_user_id', $user->id)->orWhere('target_user_id', $user->id))
        ->exists();
});

Broadcast::channel('online', function ($user) {
    $user->loadMissing(['player.latestActiveInjury', 'clanMembership.clan', 'activeChatMute', 'activeDetention']);
    $clan = $user->clanMembership?->clan;
    $detention = $user->activeDetention;

    return [
        'id' => (int) $user->id,
        'name' => (string) $user->name,
        'lvl' => (int) ($user->player?->lvl ?? 0),
        'location_id' => (int) ($user->location_id ?? 0),
        'location_scope' => app(OnlineLocationScope::class)->forUser($user),
        'time' => now()->format('H:i'),
        'last_online_at' => now()->toIso8601String(),
        'is_online' => true,
        'clan_id' => $clan?->id,
        'clan_name' => $clan?->name,
        'clan_icon' => $clan?->icon ? Storage::disk('public')->url($clan->icon) : null,
        'chat_mute_title' => $user->activeChatMute?->tooltip(),
        'chat_mute_expires_at' => $user->activeChatMute?->expires_at?->toIso8601String(),
        'is_detained' => $detention !== null,
        'detention_release_at' => $detention?->release_at?->toIso8601String(),
        'injury_expires_at' => $user->player?->latestActiveInjury?->expires_at?->toIso8601String(),
        'afk_since' => $user->afk_since?->toIso8601String(),
        'afk_message' => $user->afk_message,
        'info_url' => url('/info/u/'.$user->id),
    ];
});

Broadcast::channel('chat.main', fn ($user) => $user !== null);
Broadcast::channel('chat.trade', fn ($user) => $user !== null);
Broadcast::channel('chat.system', fn ($user) => $user !== null);

Broadcast::channel('chat.location.{mapId}', function ($user, $mapId) {
    return $user->currentLocation()->where('map_id', (int) $mapId)->exists();
});

Broadcast::channel('chat.clan.{clanId}', function ($user, $clanId) {
    $user->loadMissing('clanMembership.clan');

    return (int) ($user->clanMembership?->clan_id ?? 0) === (int) $clanId
        && $user->clanMembership?->clan?->hasPaidTax() === true;
});

Broadcast::channel('chat.party.{partyId}', function ($user, $partyId) {
    return PartyMember::query()
        ->where('party_id', (int) $partyId)
        ->where('user_id', (int) $user->id)
        ->exists();
});
