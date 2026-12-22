<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Application\UseCases;

use App\Modules\Structure\Blacksmith\Application\DTOs\ElementPageDTO;
use App\Modules\Structure\Blacksmith\Application\Mappers\ElementPageViewMapper;
use App\Modules\Structure\Blacksmith\Domain\Contracts\BlacksmithReadRepository;
use App\Modules\User\Infrastructure\Persistence\Models\User;

class GetElementsPage
{
    public function __construct(
        private readonly BlacksmithReadRepository $readRepository,
        private readonly ElementPageViewMapper $mapper,
    ) {}

    public function execute(User $user, int $blacksmithId): ElementPageDTO
    {
        return $this->mapper->map(
            blacksmith: $this->readRepository->findStructureOrFail($blacksmithId),
            items: $this->readRepository->getElementItems($user),
            stones: $this->readRepository->getElementStones($user),
        );
    }
}
