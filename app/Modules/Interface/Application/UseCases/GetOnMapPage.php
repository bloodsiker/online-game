<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\UseCases;

use App\Modules\Friend\Application\UseCases\GetMapRelations;
use App\Modules\Interface\Application\DTOs\OnMapPageDTO;
use App\Modules\Interface\Application\MapGrid\MapGridFactory;
use App\Modules\Interface\Domain\Contracts\InterfaceReadRepository;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\User\Application\Services\GameSettingsService;
use App\Modules\User\Application\Services\PlayerVisibilityMaps;
use App\Modules\User\Infrastructure\Persistence\Models\User;

class GetOnMapPage
{
    /** Карта id=1 — folder='city/main' (см. таблицу maps); используется как запасная. */
    private const DEFAULT_FOLDER = 'city/main';

    public function __construct(
        private readonly InterfaceReadRepository $readRepository,
        private readonly MapGridFactory $grids,
        private readonly PlayerVisibilityMaps $visibilityMaps,
        private readonly GameSettingsService $settings,
        private readonly GetMapRelations $relations,
    ) {}

    public function execute(?string $slug, ?User $user): OnMapPageDTO
    {
        $explicitSlug = $slug !== null && $slug !== '';
        $map = $explicitSlug ? $this->readRepository->findMapBySlug($slug) : $user?->currentLocation?->map;
        $folder = (string) ($map?->folder ?? '');
        if (! $this->grids->supports($folder)) {
            // Гость без ?s=, неизвестный слаг или карта без сетки — показываем город.
            $folder = self::DEFAULT_FOLDER;
            $map = null;
        }

        return new OnMapPageDTO(
            grid: $this->grids->forFolder($folder, $user),
            explicitSlug: $explicitSlug,
            mapSlug: $this->publicSlug($map, $user),
            liveMap: $this->liveMap($slug, $user),
            hideOtherPlayers: $this->hidesOthers($slug, $user),
            relations: $this->relations->execute($user)->toArray(),
        );
    }

    /** Слаг публичной страницы этой карты — для кнопки «глаз» в оболочке. */
    private function publicSlug(?Map $map, ?User $user): ?string
    {
        $slug = $map?->slug ?? $user?->currentLocation?->map?->slug;

        return $slug ? (string) $slug : null;
    }

    /** @return ?array{id: int, name: string} */
    private function liveMap(?string $slug, ?User $user): ?array
    {
        if ($user === null) {
            return null;
        }
        $mapId = $this->visibilityMaps->currentMapId((string) $slug, $user->currentLocation?->map_id);
        $name = $mapId !== null ? ($this->visibilityMaps->options()[$mapId] ?? null) : null;

        return $name !== null ? ['id' => (int) $mapId, 'name' => (string) $name] : null;
    }

    private function hidesOthers(?string $slug, ?User $user): bool
    {
        $liveMap = $this->liveMap($slug, $user);

        return $liveMap !== null
            && in_array($liveMap['id'], $this->settings->get((int) $user->id)['hidden_players_maps'] ?? [], true);
    }
}
