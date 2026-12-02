<?php

declare(strict_types=1);

namespace App\Modules\Party\Presentation\ViewData;

use App\Modules\Party\Application\Services\PartyService;
use Illuminate\Support\Facades\Storage;

final class PartyPageData
{
    public function __construct(private readonly PartyService $service) {}

    public function make(): array
    {
        $party = $this->service->getMyParty();

        return [
            'maxSize' => PartyService::MAX_SIZE,
            'url' => route('who.party'),
            'actions' => ['create' => route('party.create'), 'invite' => route('party.invite')],
            'party' => $party === null ? null : [
                'id' => $party->id,
                'maxSize' => $party->max_players,
                'isLeader' => $party->isLeader((int) auth()->id()),
                'kickUrl' => route('party.kick', $party->id),
                'leaveUrl' => route('party.leave', $party->id),
                'disbandUrl' => route('party.disband', $party->id),
                'members' => $party->members->map(function ($member) use ($party): array {
                    $user = $member->user;
                    $clan = $user->clanMembership?->clan;

                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'level' => (int) ($user->player?->lvl ?? 0),
                        'isLeader' => $party->isLeader($user->id),
                        'infoUrl' => route('info.user', $user->id),
                        'clanName' => $clan?->name,
                        'clanIcon' => $clan?->icon ? Storage::disk('public')->url($clan->icon) : null,
                    ];
                })->values()->all(),
            ],
        ];
    }
}
