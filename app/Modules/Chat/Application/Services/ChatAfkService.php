<?php

declare(strict_types=1);

namespace App\Modules\Chat\Application\Services;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\UseCases\SendSystemMessage;
use App\Modules\Chat\Domain\Events\ChatAfkChanged;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Режим АФК в чате: игрок отошёл, на приватные сообщения уходит автоответ.
 * Выключается вручную (кнопка, /afk) или само при любом действии игрока.
 */
final class ChatAfkService
{
    public const MESSAGE_MAX_LENGTH = 200;

    /** Автоответ одному и тому же собеседнику — не чаще раза в 5 минут. */
    private const AUTOREPLY_COOLDOWN_SECONDS = 300;

    public function __construct(private readonly SendSystemMessage $systemMessage) {}

    /** «/afk» или «/afk текст»; null — это не команда АФК. */
    public static function parseCommand(string $raw): ?string
    {
        return preg_match('/^\/afk(?:\s+(.*))?$/isu', trim($raw), $matches) === 1 ? trim($matches[1] ?? '') : null;
    }

    public static function normalizeMessage(?string $message): ?string
    {
        $message = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $message) ?? '');

        return $message === '' ? null : mb_substr($message, 0, self::MESSAGE_MAX_LENGTH);
    }

    /** Включает АФК или меняет текст автоответа; время начала АФК при смене текста сохраняется. */
    public function enable(User $user, ?string $message): void
    {
        $user->afk_since ??= now();
        $user->afk_message = self::normalizeMessage($message);
        $this->persist($user);

        $this->systemMessage->toUser($user, new LocalizedChatMessage('chat.afk_enabled', [
            'message' => $this->messageParam($user->afk_message),
        ]));
    }

    /** @return bool выключен ли режим (false — игрок и так не был АФК) */
    public function disable(User $user): bool
    {
        if ($user->afk_since === null) {
            return false;
        }

        // Текст автоответа сохраняем — при следующем включении он уже будет в окне.
        $user->afk_since = null;
        $this->persist($user);
        $this->systemMessage->toUser($user, new LocalizedChatMessage('chat.afk_disabled'));

        return true;
    }

    /** Автоответ отправителю привата, если адресат АФК. */
    public function autoReply(User $sender, ?User $target): void
    {
        if ($target === null || $target->afk_since === null
            || ! Cache::add('chat:afk_reply:'.$target->id.':'.$sender->id, true, self::AUTOREPLY_COOLDOWN_SECONDS)) {
            return;
        }

        $this->systemMessage->toUser($sender, new LocalizedChatMessage('chat.afk_autoreply', [
            'name' => $target->name,
            'duration' => $this->durationParam($target),
            'message' => $this->messageParam($target->afk_message),
        ]));
    }

    private function persist(User $user): void
    {
        // toBase(): смена АФК — не правка профиля, updated_at не трогаем.
        User::query()->whereKey($user->id)->toBase()->update([
            'afk_since' => $user->afk_since,
            'afk_message' => $user->afk_message,
        ]);
        $user->syncOriginalAttributes(['afk_since', 'afk_message']);

        Cache::forget('who:users_on_location:'.(int) $user->location_id);
        Cache::forget('who:online_users:'.(int) floor(time() / 60));
        ChatAfkChanged::dispatch((int) $user->id, $user->afk_since?->toIso8601String(), $user->afk_message);
    }

    private function messageParam(?string $message): string|LocalizedChatMessage
    {
        return $message ?? new LocalizedChatMessage('chat.afk_default_message');
    }

    /** @return array{translations: array{ru: string, uk: string}} */
    private function durationParam(User $user): array
    {
        $minutes = max(1, (int) floor($user->afk_since->diffInMinutes(now(), absolute: true)));
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        $format = fn (string $h, string $m): string => trim(($hours > 0 ? $hours.' '.$h.' ' : '').($rest > 0 || $hours === 0 ? $rest.' '.$m : ''));

        return ['translations' => ['ru' => $format('ч.', 'мин.'), 'uk' => $format('год.', 'хв.')]];
    }
}
