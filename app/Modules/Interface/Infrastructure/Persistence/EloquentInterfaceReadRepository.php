<?php

declare(strict_types=1);

namespace App\Modules\Interface\Infrastructure\Persistence;

use App\Modules\Battle\Domain\Enums\BattleStatus;
use App\Modules\Effect\Domain\Enums\ActiveEffectType;
use App\Modules\Interface\Domain\Contracts\InterfaceReadRepository;
use App\Modules\Location\Domain\Contracts\LocationReadRepository;
use App\Modules\Location\Infrastructure\Persistence\Models\Map;
use App\Modules\Player\Infrastructure\Persistence\Models\PlayerActiveEffect;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;

class EloquentInterfaceReadRepository implements InterfaceReadRepository
{
    public function __construct(private readonly LocationReadRepository $locations) {}

    public function findMapBySlug(string $slug): ?Map
    {
        return Map::where('slug', $slug)->first();
    }

    public function viewExists(string $view): bool
    {
        return View::exists($view);
    }

    public function getUsersOnLocation(int $locationId): Collection
    {
        return $this->locations->getLocationUsers($locationId);
    }

    public function getOnlineUsers(Carbon $threshold): Collection
    {
        $bucket = (int) floor(time() / 60);

        return Cache::remember(
            'who:online_users:'.$bucket,
            now()->addSeconds(10),
            fn (): Collection => User::with(['player', 'clanMembership.clan', 'activeChatMute'])
                ->where('last_online_at', '>=', $threshold)
                ->orderByDesc('last_online_at')
                ->get(),
        )->filter(static fn (User $user): bool => $user->last_online_at?->gte($threshold) ?? false)
            ->values()->load(['activeDetention', 'player.latestActiveInjury']);
    }

    public function getPlayerActiveEffects(int $playerId): Collection
    {
        $damageEffectTypes = collect(ActiveEffectType::cases())
            ->filter(static fn (ActiveEffectType $type): bool => $type->isDoT())
            ->map(static fn (ActiveEffectType $type): string => $type->value)
            ->all();

        return PlayerActiveEffect::where('player_id', $playerId)
            ->where(function ($query) use ($damageEffectTypes): void {
                $query->where(function ($timedQuery): void {
                    $timedQuery->whereNull('battle_id')
                        ->where(fn ($expiresQuery) => $expiresQuery
                            ->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now()));
                })->orWhere(function ($battleQuery) use ($damageEffectTypes): void {
                    $battleQuery->whereNotNull('battle_id')
                        ->whereIn('type', $damageEffectTypes)
                        ->where('stacks', '>', 0)
                        ->whereHas('battle', fn ($query) => $query->where('status', BattleStatus::ACTIVE));
                });
            })
            ->with('effect')
            ->get();
    }
}
