<?php

declare(strict_types=1);

namespace App\Modules\Player\Application\UseCases;

use App\Modules\Battle\Infrastructure\Persistence\BattleRepository;
use App\Modules\Player\Application\Services\Recovery\Dto\RecoveryResultDto;
use App\Modules\Player\Application\Services\Recovery\RecoveryStrategyFactory;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class HealAtStructure
{
    public function __construct(private readonly BattleRepository $battles) {}

    /** @return array{Structure, RecoveryResultDto} */
    public function execute(int $userId, int $structureId): array
    {
        return DB::transaction(function () use ($userId, $structureId): array {
            $user = User::without('player')->lockForUpdate()->findOrFail($userId);
            $structure = Structure::query()->findOrFail($structureId);
            abort_unless($structure->isHeal() && $structure->is_active
                && (int) $user->location_id === (int) $structure->location_id, 403, __('Подойдите к целительному фонтану.'));

            $player = Player::query()->lockForUpdate()->findOrFail($user->player_id);
            if ($this->battles->hasLivingPlayerInActiveBattle($user->id, $user->location_id)) {
                throw ValidationException::withMessages(['heal' => __('Завершите бой, прежде чем пользоваться фонтаном.')]);
            }

            $player->setRelation('user', $user);
            $user->setRelation('player', $player);

            return [$structure, RecoveryStrategyFactory::make($structure)->recover($player, $structure)];
        }, attempts: 3);
    }
}
