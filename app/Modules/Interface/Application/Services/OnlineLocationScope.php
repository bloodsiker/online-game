<?php

declare(strict_types=1);

namespace App\Modules\Interface\Application\Services;

use App\Modules\Dungeon\Infrastructure\Persistence\Models\DungeonSession;
use App\Modules\Location\Domain\Contracts\LocationReadRepository;
use App\Modules\User\Infrastructure\Persistence\Models\User;

final readonly class OnlineLocationScope
{
    public function __construct(private LocationReadRepository $locations) {}

    public function forUser(User $user): ?string
    {
        if ($user->currentLocation?->dungeon_id === null) {
            return 'world';
        }

        $session = $this->locations->findDungeonSessionByUserId((int) $user->id);

        return $this->forDungeonSession($session);
    }

    public function forDungeonSession(?DungeonSession $session): ?string
    {
        if ($session === null) {
            return null;
        }

        $instance = $session->dungeon_run_id === null
            ? 'session:'.$session->monsterSessionId()
            : 'run:'.$session->dungeon_run_id;

        return hash_hmac('sha256', $instance, (string) config('app.key'));
    }
}
