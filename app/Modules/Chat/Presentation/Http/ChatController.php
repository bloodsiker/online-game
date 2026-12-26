<?php

declare(strict_types=1);

namespace App\Modules\Chat\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Chat\Application\Services\ChatAfkService;
use App\Modules\Chat\Application\Services\ChatSpamGuard;
use App\Modules\Chat\Application\UseCases\GetMessages;
use App\Modules\Chat\Application\UseCases\ManageIgnore;
use App\Modules\Chat\Application\UseCases\SendMessage;
use App\Modules\Chat\Domain\Enums\ChatChannel;
use App\Modules\Event\Application\UseCases\GetActiveWorldEventWidget;
use App\Modules\Friend\Domain\Contracts\FriendRelationshipRepository;
use App\Modules\Moderation\Application\Services\CommunicationMuteService;
use App\Modules\Moderation\Domain\Enums\CommunicationScope;
use App\Modules\Party\Domain\Contracts\PartyRepositoryInterface;
use App\Modules\User\Application\Services\GameSettingsService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    private const INITIAL_HISTORY_LIMIT = 50;

    public function __construct(
        private readonly SendMessage $sendMessage,
        private readonly GetMessages $getMessages,
        private readonly ManageIgnore $manageIgnore,
        private readonly FriendRelationshipRepository $friendRelationshipRepository,
        private readonly PartyRepositoryInterface $partyRepository,
        private readonly GetActiveWorldEventWidget $getActiveWorldEventWidget,
        private readonly ChatAfkService $afk,
        private readonly ChatSpamGuard $spamGuard,
        private readonly CommunicationMuteService $mutes,
    ) {}

    public function index(GameSettingsService $settings): View
    {
        return view('chat::index', [
            'hasParty' => $this->partyRepository->findActiveByUser((int) auth()->id()) !== null,
            'hasClan' => $this->hasActiveClan(auth()->user()),
            'gameSettings' => $settings->get((int) auth()->id()),
        ]);
    }

    public function chat(Request $request, FriendRelationshipRepository $friendRepository): View
    {
        $channel = $this->availableChannel($request);
        $user = auth()->user();
        $messages = $this->getMessages->execute($user, $channel, limit: self::INITIAL_HISTORY_LIMIT);
        $party = $this->partyRepository->findActiveByUser((int) $user->id);

        return view('chat::chat', [
            'messages' => $messages,
            'channel' => $channel,
            'ignoredUserIds' => $friendRepository->getIgnoredUserIdsByPlayerId((int) $user->player_id),
            'activeWorldEvents' => $this->getActiveWorldEventWidget->execute(),
            'realtime' => [
                'userId' => (int) $user->id,
                'userName' => (string) $user->name,
                'mapId' => $user->currentLocation?->map_id === null ? null : (int) $user->currentLocation->map_id,
                'clanId' => $this->hasActiveClan($user) ? (int) $user->clanMembership->clan_id : null,
                'partyId' => $party?->id === null ? null : (int) $party->id,
            ],
        ]);
    }

    public function worldEvents(): JsonResponse
    {
        return response()->json($this->getActiveWorldEventWidget->execute());
    }

    public function chatLog(): View
    {
        return view('chat::log');
    }

    public function chatAction(Request $request, GameSettingsService $settings): View
    {
        $channel = $this->availableChannel($request);
        $gameSettings = $settings->get((int) $request->user()->id);

        return view('chat::chat-action', compact('channel', 'gameSettings'));
    }

    public function send(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:500',
            'channel' => 'required|string',
        ]);

        $channel = ChatChannel::tryFrom((string) $request->input('channel')) ?? ChatChannel::Main;
        $raw = $request->input('message');

        // /afk [текст] — включить АФК (или сменить текст автоответа); «/afk» без текста у АФК-игрока — выключить.
        $afkCommand = ChatAfkService::parseCommand((string) $raw);
        if ($afkCommand !== null) {
            $user = auth()->user();
            if ($afkCommand === '' && $user->afk_since !== null) {
                $this->afk->disable($user);
            } else {
                $this->afk->enable($user, $this->afkMessageFor($user, $afkCommand));
            }

            return response()->json(['ok' => true, 'afk' => $this->afkState($user)]);
        }

        // Private message validation
        if (preg_match('/^prv\[([^\]]+)\]\s*-?\s*(.*)/is', $raw, $m)) {
            if (trim($m[2]) === '') {
                return response()->json(['ok' => false, 'error' => 'Введите текст сообщения.']);
            }

            $target = User::where('name', trim($m[1]))->first();

            if (! $target) {
                return response()->json(['ok' => false, 'error' => 'Игрок не найден.']);
            }

            if ($target->id === auth()->id()) {
                return response()->json(['ok' => false, 'error' => 'Нельзя отправить приватное сообщение самому себе.']);
            }

            $isOnline = $target->last_online_at
                && $target->last_online_at->gt(Carbon::now()->subMinutes((int) config('game.online_timeout_minutes', 30)));

            if (! $isOnline) {
                return response()->json(['ok' => false, 'error' => "Игрок {$target->name} не в сети."]);
            }

            $isIgnored = $this->friendRelationshipRepository->isIgnoring(
                (int) $target->player_id,
                (int) auth()->user()->player_id,
            );

            if ($isIgnored) {
                return response()->json(['ok' => false, 'error' => "Игрок {$target->name} добавил вас в список игнора."]);
            }
        }

        $isPrivate = (bool) preg_match('/^prv\[/i', $raw);

        if (! $isPrivate && $channel === ChatChannel::Clan) {
            $membership = auth()->user()->clanMembership;

            if ($membership === null) {
                return response()->json(['ok' => false, 'error' => 'Вы не состоите в клане.']);
            }

            if (! $this->hasActiveClan(auth()->user())) {
                return response()->json(['ok' => false, 'error' => 'Клановый чат заблокирован до оплаты ежемесячного налога.']);
            }
        }

        if (! $isPrivate && $channel === ChatChannel::Party
            && $this->partyRepository->findActiveByUser((int) auth()->id()) === null) {
            return response()->json(['ok' => false, 'error' => 'Канал группы больше недоступен.']);
        }

        try {
            $this->sendMessage->execute(auth()->user(), $raw, $channel);
        } catch (\RuntimeException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }

        // Антиспам: за флуд или повтор одного текста — молчание на 30 минут (объявление уходит в системный чат).
        $this->spamGuard->inspect(auth()->user());

        return response()->json(['ok' => true]);
    }

    public function messages(Request $request): JsonResponse
    {
        $requestedChannel = ChatChannel::tryFrom((string) $request->query('channel')) ?? ChatChannel::Main;
        if ($requestedChannel === ChatChannel::Clan && ! $this->hasActiveClan(auth()->user())) {
            return response()->json([]);
        }

        if ($requestedChannel === ChatChannel::Party
            && $this->partyRepository->findActiveByUser((int) auth()->id()) === null) {
            return response()->json([]);
        }

        $channel = $this->availableChannel($request);
        $user = auth()->user();
        $afterId = $request->query('after_id');
        $afterId = is_numeric($afterId) ? max(0, (int) $afterId) : null;
        $messages = $this->getMessages->execute($user, $channel, $afterId, $afterId > 0 ? 100 : self::INITIAL_HISTORY_LIMIT);

        return response()->json($messages);
    }

    public function partyAvailability(): JsonResponse
    {
        return response()->json([
            'has_party' => $this->partyRepository->findActiveByUser((int) auth()->id()) !== null,
            'has_clan' => $this->hasActiveClan(auth()->user()),
            'server_time_ms' => now()->getTimestampMs(),
        ]);
    }

    public function afk(): JsonResponse
    {
        return response()->json(['ok' => true, 'afk' => $this->afkState(auth()->user())]);
    }

    public function updateAfk(Request $request, ChatAfkService $afk): JsonResponse
    {
        $data = $request->validate([
            'enabled' => 'required|boolean',
            'message' => 'nullable|string|max:'.ChatAfkService::MESSAGE_MAX_LENGTH,
        ]);
        $user = auth()->user();

        if ($data['enabled']) {
            $afk->enable($user, $this->afkMessageFor($user, $data['message'] ?? null));
        } else {
            $afk->disable($user);
        }

        return response()->json(['ok' => true, 'afk' => $this->afkState($user)]);
    }

    public function addIgnore(Request $request): JsonResponse
    {
        $request->validate(['user_id' => 'required|integer|exists:users,id']);
        $this->manageIgnore->add(auth()->user(), (int) $request->input('user_id'));

        return response()->json(['ok' => true]);
    }

    public function removeIgnore(int $userId): JsonResponse
    {
        $this->manageIgnore->remove(auth()->user(), $userId);

        return response()->json(['ok' => true]);
    }

    public function ignoreList(): View
    {
        $ignores = $this->manageIgnore->list(auth()->user());

        return view('chat::ignores', compact('ignores'));
    }

    /** Под проклятием молчания текст автоответа не сохраняется — иначе это обход мута. */
    private function afkMessageFor(User $user, ?string $message): ?string
    {
        return $this->mutes->activeMute($user, CommunicationScope::Chat) === null ? $message : null;
    }

    /** @return array{enabled: bool, message: ?string, since: ?string} */
    private function afkState(User $user): array
    {
        return [
            'enabled' => $user->afk_since !== null,
            'message' => $user->afk_message,
            'since' => $user->afk_since?->toIso8601String(),
        ];
    }

    private function availableChannel(Request $request, string $input = 'channel'): ChatChannel
    {
        $channel = ChatChannel::tryFrom((string) $request->input($input, ChatChannel::Main->value))
            ?? ChatChannel::Main;

        if ($channel === ChatChannel::Party
            && $this->partyRepository->findActiveByUser((int) auth()->id()) === null) {
            return ChatChannel::Main;
        }

        if ($channel === ChatChannel::Clan && ! $this->hasActiveClan(auth()->user())) {
            return ChatChannel::Main;
        }

        return $channel;
    }

    private function hasActiveClan(User $user): bool
    {
        $user->loadMissing('clanMembership.clan');

        return $user->clanMembership?->clan?->hasPaidTax() === true;
    }
}
