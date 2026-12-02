<?php

declare(strict_types=1);

namespace App\Modules\Post\Presentation\Services;

use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Pagination\LengthAwarePaginator;

final class PostPagePresenter
{
    public function present(array $data, array $tooltips): array
    {
        $user = request()->user();
        $mode = $data['mode'];
        $tabs = [];
        foreach (['inbox' => 'Входящие сообщения', 'outpost' => 'Отправленные сообщения', 'outbox' => 'Отправка письма', 'administration' => 'post.write_administration'] as $key => $label) {
            $tabs[] = ['key' => $key, 'label' => __($label), 'url' => route('post', ['mode' => $key])];
        }
        $rows = collect($data['letters'])->map(fn ($letter) => $this->letter($letter, (int) $user->id, false))->all();
        $thread = $data['administrationThread'] ?? null;
        $threads = $data['administrationThreads'] ?? collect();
        $messages = $data['administrationMessages'] ?? collect();
        $labels = [];
        foreach (['write_administration', 'hint', 'new', 'subject', 'text', 'send', 'history', 'empty'] as $key) {
            $labels['post.'.$key] = __('post.'.$key);
        }

        return [
            'mode' => $mode, 'tabs' => $tabs, 'letters' => $rows, 'labels' => $labels,
            'letter' => $data['letter'] ? $this->letter($data['letter'], (int) $user->id, true) : null,
            'capacity' => $data['capacity'], 'used' => $data['inboxCount'], 'tax' => $data['tax'],
            'tooltips' => $tooltips, 'money' => (int) $user->money, 'diamonds' => (int) $user->diamond,
            'exit' => ['label' => __('Выход'), 'url' => route('location')],
            'routes' => ['bulk' => route('post.bulk'), 'send' => route('post.send'), 'administration' => route('post.administration.send'), 'newAdministration' => route('post', ['mode' => 'administration'])],
            'draft' => ['nick' => old('nick', request('to', '')), 'subject' => old('subject', ''), 'text' => old('text', ''), 'money' => old('money', 0)],
            'thread' => $thread ? ['id' => $thread->id, 'subject' => $thread->subject] : null,
            'messages' => $messages->map(fn ($message) => ['id' => $message->id, 'sender' => $message->is_to_administration ? $message->sender?->name : __('post.administration'), 'date' => $message->created_at->format('d.m.Y H:i'), 'text' => $message->text])->all(),
            'threads' => collect($threads instanceof AbstractPaginator ? $threads->items() : $threads)->map(fn ($entry) => ['id' => $entry->id, 'subject' => $entry->subject, 'status' => __('post.'.$entry->administration_status), 'date' => $entry->administration_last_message_at?->format('d.m.Y H:i'), 'url' => route('post', ['mode' => 'administration', 'reply_to' => $entry->id])])->values()->all(),
            'pagination' => $threads instanceof LengthAwarePaginator && $threads->hasPages() ? ['current' => $threads->currentPage(), 'last' => $threads->lastPage(), 'previous' => $threads->previousPageUrl(), 'next' => $threads->nextPageUrl(), 'pages' => $threads->getUrlRange(max(1, $threads->currentPage() - 5), min($threads->lastPage(), $threads->currentPage() + 5)), 'firstUrl' => $threads->url(1), 'lastUrl' => $threads->url($threads->lastPage())] : null,
        ];
    }

    private function letter($letter, int $userId, bool $opened): array
    {
        $recipient = (int) $letter->recipient_user_id === $userId;
        $info = $letter->shareItem;
        $administration = $letter->isAdministrationReply() || $letter->is_to_administration;

        return [
            'id' => (int) $letter->id, 'url' => route('post.letter', ['id' => $letter->id]),
            'subject' => $letter->subject, 'text' => $opened ? $letter->text : null,
            'sender' => $letter->isAdministrationReply() ? __('post.administration') : ($letter->isSystem() ? __('Системное сообщение') : ($letter->sender?->name ?? '—')),
            'recipient' => $letter->is_to_administration ? __('post.administration') : ($letter->recipient?->name ?? '—'),
            'isRecipient' => $recipient, 'isRead' => $letter->isRead(), 'isSystem' => $letter->isSystem(),
            'date' => $letter->created_at->format('d.m.y H:i'), 'storageLeft' => $letter->storageLeft(),
            'money' => (int) $letter->money, 'moneyClaimed' => $letter->money_claimed_at !== null,
            'item' => $info ? ['id' => $info->id, 'name' => $info->name, 'image' => $info->image, 'count' => (int) $letter->item_amount] : null,
            'itemClaimed' => $letter->item_claimed_at !== null,
            'canClaim' => $recipient && $letter->hasUnclaimedAttachments(),
            'claimUrl' => route('post.claim', ['id' => $letter->id]), 'deleteUrl' => route('post.delete', ['id' => $letter->id]),
            'replyUrl' => $administration ? route('post', ['mode' => 'administration', 'reply_to' => $letter->administration_thread_id ?? $letter->id]) : ($recipient && ! $letter->isSystem() ? route('post', ['mode' => 'outbox', 'to' => $letter->sender?->name]) : null),
        ];
    }
}
