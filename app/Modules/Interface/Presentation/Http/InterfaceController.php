<?php

declare(strict_types=1);

namespace App\Modules\Interface\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Friend\Domain\Contracts\FriendRelationshipRepository;
use App\Modules\Interface\Application\DTOs\HeroEffectDTO;
use App\Modules\Interface\Application\Services\PlayerOnlinePresenceService;
use App\Modules\Interface\Application\UseCases\GetHeroPage;
use App\Modules\Interface\Application\UseCases\GetOnMapPage;
use App\Modules\Interface\Application\UseCases\GetWhoPage;
use App\Modules\Interface\Application\UseCases\HeartbeatPlayer;
use App\Modules\Post\Application\UseCases\GetMailbox;
use App\Modules\Premium\Application\Services\PremiumBonusService;
use App\Modules\Race\Infrastructure\Persistence\Models\Race;
use App\Modules\Race\Infrastructure\Persistence\Models\RaceAvatar;
use App\Modules\Share\Infrastructure\Persistence\SchemaTables;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Prison\Application\Services\DetentionService;
use App\Modules\User\Application\Services\GameSettingsService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InterfaceController extends Controller
{
    public function __construct(
        private readonly GetOnMapPage $getOnMapPage,
        private readonly GetWhoPage $getWhoPage,
        private readonly GetHeroPage $getHeroPage,
        private readonly HeartbeatPlayer $heartbeatPlayer,
        private readonly GetMailbox $mailbox,
        private readonly GameSettingsService $gameSettings,
        private readonly PlayerOnlinePresenceService $onlinePresence,
        private readonly SchemaTables $schemaTables,
        private readonly PremiumBonusService $premiumBonuses,
        private readonly DetentionService $detention,
    ) {}

    public function index()
    {
        return $this->gameView();
    }

    public function main()
    {
        return $this->gameView();
    }

    public function game()
    {
        return $this->gameView();
    }

    public function finishCharacterTutorial(Request $request): JsonResponse
    {
        $this->gameSettings->update($request->user()->id, ['character_tutorial_pending' => false]);

        return response()->json(['ok' => true]);
    }

    public function interface()
    {
        return view('interface::interface');
    }

    public function onMap(Request $request)
    {
        /** @var ?User $user */
        $user = Auth::user();

        $page = $this->getOnMapPage->execute($request->string('s')->toString(), $user);

        return view('interface::on-map', [
            'mapFrame' => [
                'grid' => $page->grid?->toArray(),
                'showHeader' => ! $request->has('hide'),
                'explicitSlug' => $page->explicitSlug,
                'mapSlug' => $page->mapSlug,
                'publicMapUrl' => $page->mapSlug ? route('map.public', ['slug' => $page->mapSlug]) : null,
                'liveMap' => $page->liveMap,
                'hideOtherPlayers' => $page->hideOtherPlayers,
                'relations' => $page->relations,
                'viewerId' => (int) ($user?->id ?? 0),
                'locationId' => (int) ($user?->location_id ?? 0),
                'locale' => app()->getLocale(),
                'homeUrl' => route('on_map', ['hide' => 1]),
                'labels' => [
                    'enemy' => __('враг'),
                    'clan' => __('соклан'),
                    'friend' => __('друг'),
                    'notInDungeon' => __('Вы не в подземелье'),
                    'share' => __('Поделиться'),
                    'chatUnavailable' => __('Чат ещё загружается. Попробуйте ещё раз.'),
                ],
            ],
        ]);
    }

    public function menu()
    {
        return view('interface::menu');
    }

    public function who(Request $request, FriendRelationshipRepository $friendRepository): View|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $page = $this->getWhoPage->execute($user);
        $viewerLocationId = (int) $user->location_id;

        if ($request->expectsJson()) {
            return response()->json([
                'locationUsers' => array_values($page->onlineOnLocation),
                'onlineUsers' => array_values($page->onlineInGame),
                'viewerLocationId' => $viewerLocationId,
            ])->header('Cache-Control', 'no-store, private');
        }

        return view('interface::who', [
            'page' => $page,
            'viewerLocationId' => $viewerLocationId,
            'gameSettings' => $this->gameSettings->get((int) $user->id),
            'ignoredUserIds' => $friendRepository->getIgnoredUserIdsByPlayerId((int) $user->player_id),
        ]);
    }

    public function hero()
    {
        /** @var User $user */
        $user = Auth::user();

        $page = $this->getHeroPage->execute($user);
        $player = $page->player;
        $premiumService = $this->premiumBonuses;
        $premiumPeriod = $premiumService->period((int) $player->user_id);
        $premiumLevel = $premiumPeriod ? ($premiumService->level((int) $player->user_id)?->level ?? 0) : null;

        return view('interface::hero', [
            'hero' => [
                'isAdmin' => (bool) $player->user->is_admin,
                'level' => (int) $player->lvl,
                'hp' => ['current' => (int) $player->hp_now, 'max' => (int) $page->playerDecorator->getHpMax(), 'percent' => (float) $player->getPercentHp()],
                'mp' => ['current' => (int) $player->mp_now, 'max' => (int) $page->playerDecorator->getMpMax(), 'percent' => (float) $player->getPercentMp()],
                'experience' => $player->getPercentExp(),
                'money' => (int) $player->user->money,
                'diamond' => (int) $player->user->diamond,
                'avatar' => public_media_url($user->profile?->avatar, fallback: 'img/avatar/dark_elf.jpg'),
                'effects' => array_map(static fn (HeroEffectDTO $effect): array => $effect->toArray(), $page->activeEffects),
                'premium' => $premiumPeriod === null ? null : [
                    'level' => $premiumLevel,
                    'remaining' => max(0, (int) now()->diffInSeconds($premiumPeriod->expires_at, false)),
                    'title' => __('premium.level', ['level' => $premiumLevel]).' — '.$premiumPeriod->expires_at->format('d.m.Y H:i'),
                    'url' => route('premium.status', absolute: false),
                ],
                'urls' => ['character' => route('character')],
            ],
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $detentionService = $this->detention;
        $released = $detentionService->releaseIfExpired($user);
        $heartbeat = $this->heartbeatPlayer->execute($user);
        $payload = $heartbeat->toArray();

        $detention = $detentionService->activeFor($user);
        if ($detention !== null) {
            $payload['detention_url'] = route('prison.index', ['id' => $detention->prison_structure_id]);
        } elseif ($released) {
            $payload['prison_released_url'] = route('location');
        }

        if ($heartbeat->dead) {
            $payload['death_url'] = route('location');
        }

        return response()->json($payload);
    }

    public function csrfToken(Request $request): JsonResponse
    {
        return response()->json([
            'token' => $request->session()->token(),
        ])->header('Cache-Control', 'no-store, private');
    }

    private function gameView(): View|RedirectResponse
    {
        /** @var ?User $user */
        $user = Auth::user();

        if (! $user instanceof User) {
            return redirect()->route('index');
        }

        // Отметка «онлайн» сразу при входе: иначе фреймы «Кто онлайн» и локации рендерятся
        // по устаревшему last_online_at (сокет-присутствие обновляет его асинхронно, через очередь),
        // и только что зашедший игрок видит себя офлайн и не попадает в список онлайна.
        if ($user->player_id !== null) {
            $this->onlinePresence->touch((int) $user->id, now());
        }

        $adminToolUsers = $user->is_admin
            ? User::query()
                ->without('player')
                ->select(['id', 'name'])
                ->whereNotNull('player_id')
                ->orderBy('name')
                ->get()
            : collect();
        $adminToolPrisons = $user->is_admin
            ? Structure::query()
                ->with('location')
                ->where('type', Structure::TYPE_PRISON)
                ->whereNotNull('location_id')
                ->orderBy('id')
                ->get()
            : collect();

        $races = Race::query()->select(['id', 'name'])->orderBy('name')->get();

        $myAvatars = $this->schemaTables->has('race_avatars') && $user->player !== null
            ? RaceAvatar::query()
                ->where('race_id', $user->player->race_id)
                ->where('sex', (string) $user->profile?->sex)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        return view('interface::index', [
            'hasUnreadMail' => $this->mailbox->hasUnread($user),
            'adminToolUsers' => $adminToolUsers,
            'adminToolPrisons' => $adminToolPrisons,
            'races' => $races,
            'myAvatars' => $myAvatars,
            'gameSettings' => $this->gameSettings->get($user->id),
        ]);
    }
}
