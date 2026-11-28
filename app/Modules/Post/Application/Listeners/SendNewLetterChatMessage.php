<?php

declare(strict_types=1);

namespace App\Modules\Post\Application\Listeners;

use App\Modules\Chat\Application\DTOs\LocalizedChatMessage;
use App\Modules\Chat\Application\Services\ChatService;
use App\Modules\Post\Domain\Events\MailboxUnreadStateUpdated;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Новое письмо: личное системное сообщение в чат со ссылкой на почту (как при награде за квест). */
final readonly class SendNewLetterChatMessage
{
    public function __construct(private ChatService $chatService) {}

    public function handle(MailboxUnreadStateUpdated $event): void
    {
        if (! $event->newLetter) {
            return;
        }

        $user = User::query()->find($event->userId);
        if ($user === null) {
            return;
        }

        $this->chatService->sendSystemToUser($user, new LocalizedChatMessage('chat.mail_new', [
            'link' => new LocalizedChatMessage('chat.mail_link', ['url' => route('post')]),
        ]));
    }
}
