<?php

declare(strict_types=1);

namespace App\Modules\Location\Presentation\ViewData;

use App\Modules\Location\Application\DTOs\LocationPageDTO;

final class LocationScene
{
    /** @return array<string, mixed> */
    public static function fromPage(LocationPageDTO $page): array
    {
        return [
            'locationId' => $page->locationId,
            'name' => $page->name,
            'description' => $page->description,
            'warnings' => $page->warnings,
            'image' => $page->image,
            'visualEffect' => $page->visualEffect,
            'hasBattle' => $page->hasBattle,
            'battleUrl' => $page->battleUrl,
            'monsters' => $page->hasBattle ? [] : $page->monsters,
            'npcs' => $page->hasBattle ? [] : $page->npcs,
            'moves' => $page->moves,
            'itemsOnLocationCount' => $page->itemsOnLocationCount,
            'takeItemsUrl' => $page->takeItemsUrl,
            'structures' => $page->structures,
            'gateActions' => $page->gateActions,
            'users' => json_decode($page->locationUsersJson, true) ?? [],
            'playerFrame' => $page->playerFrame,
            'dungeonSessionId' => $page->dungeonSession?->sessionId,
        ];
    }
}
