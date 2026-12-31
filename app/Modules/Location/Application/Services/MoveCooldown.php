<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Services;

use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Premium\Domain\Enums\PremiumBonus;
use App\Modules\Weather\Application\Services\WeatherService;
use Illuminate\Support\Facades\Cache;

/**
 * Задержка после перехода между локациями: погода (метель/попутный ветер) задаёт базу,
 * премиум «Скорость передвижения» сокращает её на свой процент.
 */
final readonly class MoveCooldown
{
    /** Обычная задержка перехода в клиенте, мс (parent.cooldownDuration). */
    public const DEFAULT_MS = 1200;

    /** Нижняя граница, чтобы бонусы не превращали переход в мгновенный. */
    public const MIN_MS = 300;

    /** Запас серверной блокировки на доставку запроса — повторный клик после полосы не теряется. */
    private const SERVER_SLACK_MS = 200;

    public function __construct(
        private WeatherService $weather,
        private PremiumBonusService $premium,
    ) {}

    /** Длительность полосы перехода для клиента, мс; null — обычная (клиент берёт свою по умолчанию). */
    public function durationMs(int $userId, int $locationId): ?int
    {
        $weatherMs = $this->weather->moveCooldownMs($locationId);
        $percent = $this->speedPercent(userId: $userId);
        if ($percent <= 0) {
            return $weatherMs;
        }

        $base = $weatherMs ?? self::DEFAULT_MS;

        return max(self::MIN_MS, (int) round($base * (1 - $percent / 100)));
    }

    /**
     * Серверный антифлуд перехода. Блокировка хранится как отметка времени в мс:
     * TTL кеша в Redis целый и не меньше секунды, а с бонусами переход короче.
     */
    public function tryAcquire(int $userId, int $locationId): bool
    {
        $key = 'cd:move:'.$userId;
        $now = (int) floor(microtime(true) * 1000);
        if ((int) Cache::get($key, 0) > $now) {
            return false;
        }

        $lockMs = max(self::MIN_MS - self::SERVER_SLACK_MS, ($this->durationMs(userId: $userId, locationId: $locationId) ?? self::DEFAULT_MS) - self::SERVER_SLACK_MS);
        Cache::put($key, $now + $lockMs, (int) ceil($lockMs / 1000) + 1);

        return true;
    }

    private function speedPercent(int $userId): float
    {
        return $userId > 0 ? $this->premium->value($userId, PremiumBonus::MOVE_SPEED) : 0.0;
    }
}
