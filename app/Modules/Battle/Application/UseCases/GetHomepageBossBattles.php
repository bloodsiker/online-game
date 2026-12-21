<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\UseCases;

use App\Modules\Battle\Domain\Contracts\HomepageBossBattlesReader;
use App\Modules\Battle\Infrastructure\Persistence\Models\Battle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

final readonly class GetHomepageBossBattles
{
    public const CACHE_KEY = 'homepage:boss-battles';

    /** Страховка на случай, если сброс при начале боя не сработал, а также для смены статуса «идёт / завершён». */
    private const TTL_SECONDS = 60;

    public function __construct(private HomepageBossBattlesReader $battles) {}

    /** @return Collection<int, Battle> */
    public function execute(): Collection
    {
        return Cache::remember(self::CACHE_KEY, self::TTL_SECONDS, fn (): Collection => $this->battles->latest(limit: 10));
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
