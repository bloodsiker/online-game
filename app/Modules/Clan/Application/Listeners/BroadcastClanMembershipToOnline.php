<?php

declare(strict_types=1);

namespace App\Modules\Clan\Application\Listeners;

use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanMember;
use App\Modules\Interface\Domain\Events\OnlinePlayerStatusChanged;
use Illuminate\Support\Facades\Storage;

/**
 * Клан игрока в списке онлайна берётся из данных присутствия, запомненных при входе.
 * При вступлении/выходе сообщаем всем открытым клиентам новый клан (или его отсутствие).
 */
final class BroadcastClanMembershipToOnline
{
    public function joined(ClanMember $member): void
    {
        $clan = Clan::query()->select(['id', 'name', 'icon'])->find($member->clan_id);

        OnlinePlayerStatusChanged::dispatch((int) $member->user_id, [
            'clan_id' => $clan?->id,
            'clan_name' => $clan?->name,
            'clan_icon' => $clan?->icon ? Storage::disk('public')->url($clan->icon) : null,
        ]);
    }

    public function left(ClanMember $member): void
    {
        OnlinePlayerStatusChanged::dispatch((int) $member->user_id, ['clan_id' => null, 'clan_name' => null, 'clan_icon' => null]);
    }
}
