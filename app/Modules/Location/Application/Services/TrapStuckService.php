<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Services;

use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Cache;

/** Увязание (трясина): пока не истекло, герой не может покинуть локацию. Хранится в кэше — сбрасывается само. */
final class TrapStuckService
{
    public function stick(User $user, int $seconds, string $message): void
    {
        if ($seconds <= 0) {
            return;
        }

        Cache::put($this->key($user), ['until' => now()->addSeconds($seconds)->getTimestamp(), 'message' => $message], $seconds);
    }

    /** Текст блокировки, если герой ещё увяз; `:seconds` заменяется оставшимися секундами. */
    public function blockMessage(User $user): ?string
    {
        $state = Cache::get($this->key($user));
        if (! is_array($state)) {
            return null;
        }

        $left = (int) $state['until'] - now()->getTimestamp();
        if ($left <= 0) {
            return null;
        }

        return str_replace(':seconds', (string) $left, (string) $state['message']);
    }

    /** Момент (unix ms), до которого герой увяз, или null — для полосы задержки в hero-фрейме. */
    public function stuckUntilMs(User $user): ?int
    {
        $state = Cache::get($this->key($user));
        if (! is_array($state) || (int) $state['until'] <= now()->getTimestamp()) {
            return null;
        }

        return (int) $state['until'] * 1000;
    }

    public function release(User $user): void
    {
        Cache::forget($this->key($user));
    }

    private function key(User $user): string
    {
        return 'trap:stuck:'.$user->id;
    }
}
