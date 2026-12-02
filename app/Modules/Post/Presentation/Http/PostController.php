<?php

declare(strict_types=1);

namespace App\Modules\Post\Presentation\Http;

use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ShareItemTooltipStrategy;
use App\Modules\Post\Application\Services\AdministrationMailService;
use App\Modules\Post\Application\UseCases\BulkLetters;
use App\Modules\Post\Application\UseCases\DeleteLetter;
use App\Modules\Post\Application\UseCases\GetMailbox;
use App\Modules\Post\Application\UseCases\ReadLetter;
use App\Modules\Post\Application\UseCases\SendLetter;
use App\Modules\Post\Domain\Exceptions\ClaimAttachmentsBlocked;
use App\Modules\Post\Presentation\Services\PostPagePresenter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

final class PostController
{
    public function __construct(
        private readonly GetMailbox $mailbox,
        private readonly SendLetter $sendLetter,
        private readonly ReadLetter $readLetter,
        private readonly DeleteLetter $deleteLetter,
        private readonly BulkLetters $bulkLetters,
        private readonly ItemTooltipCollector $tooltipCollector,
        private readonly AdministrationMailService $administrationMail,
        private readonly PostPagePresenter $pages,
    ) {}

    public function index(Request $request): mixed
    {
        $mode = (string) $request->query('mode', 'inbox');
        if (! in_array($mode, ['inbox', 'outpost', 'outbox', 'administration'], strict: true)) {
            $mode = 'inbox';
        }

        $user = $request->user();
        abort_unless($user, 401);
        $thread = $mode === 'administration' && $request->filled('reply_to')
            ? $this->administrationMail->thread($request->integer('reply_to'), $user) : null;

        return $this->render([
            'mode' => $mode,
            'administrationThread' => $thread,
            'administrationMessages' => $thread ? $this->administrationMail->messages($thread) : collect(),
            'administrationThreads' => $mode === 'administration'
                ? $this->administrationMail->threads()->where('sender_user_id', $user->id)->orderByDesc('administration_last_message_at')->paginate(20)->withQueryString()
                : collect(),
            'letters' => match ($mode) {
                'inbox' => $this->mailbox->inbox($user),
                'outpost' => $this->mailbox->sent($user),
                default => collect(),
            },
            'inboxCount' => $this->mailbox->inboxCount($user),
            'capacity' => GetMailbox::CAPACITY,
            'tax' => SendLetter::TAX,
            'letter' => null,
            'itemTooltipScript' => '',
        ]);
    }

    public function letter(Request $request, int $id): mixed
    {
        $user = $request->user();
        $letter = $this->readLetter->execute($user, $id);

        if ($letter === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Письмо не найдено.')], 404);
            }

            return redirect()->route('post');
        }

        // Письмо показывается в правом окне, список остаётся слева — как на проде
        $mode = $letter->recipient_user_id === $user->id ? 'inbox' : 'outpost';

        if ($letter->shareItem) {
            $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy([$letter->shareItem]));
        }

        return $this->render([
            'mode' => $mode,
            'letters' => $mode === 'inbox' ? $this->mailbox->inbox($user) : $this->mailbox->sent($user),
            'inboxCount' => $this->mailbox->inboxCount($user),
            'capacity' => GetMailbox::CAPACITY,
            'tax' => SendLetter::TAX,
            'letter' => $letter,
            'itemTooltipScript' => $letter->shareItem ? $this->tooltipCollector->renderScript() : '',
        ]);
    }

    public function bulk(Request $request): mixed
    {
        $action = (string) $request->input('action', '');
        $ids = (array) $request->input('ids', []);
        $mode = $request->input('from') === 'outpost' ? 'outpost' : 'inbox';

        try {
            $affected = $this->bulkLetters->execute($request->user(), $ids, $action);
        } catch (ClaimAttachmentsBlocked $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->route('post', ['mode' => $mode])->with('post_error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => $affected > 0, 'message' => __($affected > 0 ? match ($action) {
                'claim' => 'Ценности забраны.', 'delete' => 'Письма удалены.', default => 'Ценности забраны, письма удалены.'
            } : 'Выберите письма.'), 'nextUrl' => route('post', ['mode' => $mode])]);
        }

        return redirect()->route('post', ['mode' => $mode])->with(
            $affected > 0 ? 'post_success' : 'post_error',
            $affected > 0
                ? match ($action) {
                    'claim' => 'Ценности забраны.',
                    'delete' => 'Письма удалены.',
                    default => 'Ценности забраны, письма удалены.',
                }
            : 'Выберите письма.',
        );
    }

    public function send(Request $request): mixed
    {
        $result = $this->sendLetter->execute(
            sender: $request->user(),
            nick: (string) $request->input('nick', ''),
            subject: (string) $request->input('subject', ''),
            text: (string) $request->input('text', ''),
            money: (int) $request->input('money', 0),
        );

        if ($request->expectsJson()) {
            return response()->json(['success' => $result->ok, 'message' => __($result->message), 'nextUrl' => $result->ok ? route('post', ['mode' => 'outpost']) : null]);
        }

        if (! $result->ok) {
            return redirect()->route('post', ['mode' => 'outbox'])
                ->with('post_error', $result->message)
                ->withInput();
        }

        return redirect()->route('post', ['mode' => 'outpost'])->with('post_success', $result->message);
    }

    public function claim(Request $request, int $id): mixed
    {
        try {
            $affected = $this->bulkLetters->execute($request->user(), [$id], 'claim');
        } catch (ClaimAttachmentsBlocked $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->route('post.letter', $id)->with('post_error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => $affected > 0, 'message' => __($affected > 0 ? 'Вложения получены.' : 'Забирать нечего.')]);
        }

        return redirect()->route('post.letter', $id)->with(
            $affected > 0 ? 'post_success' : 'post_error',
            $affected > 0 ? 'Вложения получены.' : 'Забирать нечего.',
        );
    }

    public function delete(Request $request, int $id): mixed
    {
        $this->deleteLetter->execute($request->user(), $id);

        $mode = (string) $request->input('from', 'inbox');

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => __('Письмо удалено.'), 'nextUrl' => route('post', ['mode' => $mode === 'outpost' ? 'outpost' : 'inbox'])]);
        }

        return redirect()->route('post', ['mode' => $mode === 'outpost' ? 'outpost' : 'inbox'])
            ->with('post_success', 'Письмо удалено.');
    }

    private function render(array $data): mixed
    {
        if (request()->boolean('plain') && ! request()->expectsJson()) {
            return view('post::index', $data);
        }
        $data['letters'] = new Collection($data['letters']->all());
        $data['letters']->loadMissing(['sender', 'recipient', 'shareItem']);
        $this->tooltipCollector->collectFrom(new ShareItemTooltipStrategy($data['letters']->pluck('shareItem')->filter()->unique('id')));
        $page = $this->pages->present($data, $this->tooltipCollector->all());

        return request()->expectsJson() ? response()->json($page) : view('post::vue-page', compact('page'));
    }
}
