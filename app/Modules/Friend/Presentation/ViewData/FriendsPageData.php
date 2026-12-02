<?php

declare(strict_types=1);

namespace App\Modules\Friend\Presentation\ViewData;

use App\Modules\Friend\Application\DTOs\FriendEntryDTO;
use App\Modules\Friend\Application\DTOs\FriendsFrameDTO;
use App\Modules\Friend\Application\DTOs\FriendsPageDTO;

final class FriendsPageData
{
    public function make(FriendsPageDTO|FriendsFrameDTO $source): array
    {
        $page = ['url' => route($source instanceof FriendsFrameDTO ? 'who.friends' : 'friends'), 'contactsUrl' => route('friends')];
        foreach (get_object_vars($source) as $group => $entries) {
            $page[$group] = array_map(function (FriendEntryDTO $entry) use ($group): array {
                return [
                    ...get_object_vars($entry),
                    'infoUrl' => route('info.user', $entry->userId),
                    'clanUrl' => $entry->clanId ? route('clan.public', $entry->clanId) : null,
                    'removeUrl' => route(match ($group) {
                        'enemies' => 'enemies.remove',
                        'ignores' => 'ignores.remove',
                        default => 'friends.remove',
                    }, $entry->relationshipId),
                    'acceptUrl' => route('friends.accept', $entry->relationshipId),
                    'declineUrl' => route('friends.decline', $entry->relationshipId),
                ];
            }, $entries);
        }
        $page['actions'] = [
            'friends' => route('friends.add'),
            'enemies' => route('enemies.add'),
            'ignores' => route('ignores.add'),
        ];

        return $page;
    }
}
