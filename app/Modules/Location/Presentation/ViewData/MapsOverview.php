<?php

declare(strict_types=1);

namespace App\Modules\Location\Presentation\ViewData;

use App\Modules\Location\Application\DTOs\MapsPageDTO;
use App\Modules\Location\Application\DTOs\MapTreeNodeDTO;

final class MapsOverview
{
    public function make(MapsPageDTO $page): array
    {
        return [
            'mapsCount' => $page->mapsCount,
            'locationsCount' => $page->locationsCount,
            'roots' => array_map($this->node(...), $page->roots),
        ];
    }

    private function node(MapTreeNodeDTO $node): array
    {
        return [
            'id' => $node->id,
            'name' => $node->name,
            'isCurrent' => $node->isCurrent,
            'url' => route('map.public', ['slug' => $node->slug]),
            'monstersUrl' => route('map.monsters', ['map' => $node->id]),
            'resourcesUrl' => route('map.resources', ['map' => $node->id]),
            'children' => array_map($this->node(...), $node->children),
        ];
    }
}
