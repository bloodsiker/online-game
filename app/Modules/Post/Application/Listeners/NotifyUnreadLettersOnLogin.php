<?php

declare(strict_types=1);

namespace App\Modules\Post\Application\Listeners;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Post\Application\UseCases\GetMailbox;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Events\Login;

/** Вход в игру: если накопились непрочитанные письма (пришли офлайн) — напоминаем одним сообщением в чате. */
final readonly class NotifyUnreadLettersOnLogin
{
    public function __construct(private ChatService $chatService, private GetMailbox $mailbox) {}

    public function handle(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $count = $this->mailbox->unreadCount($user);
        if ($count < 1) {
            return;
        }

        $this->chatService->sendSystemToUser($user, new LocalizedChatMessage('chat.mail_unread', [
            'count' => $count,
            'link' => new LocalizedChatMessage('chat.mail_link', ['url' => route('post')]),
        ]));
    }
}
