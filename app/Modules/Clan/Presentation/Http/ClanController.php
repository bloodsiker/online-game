<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Clan\Application\Requests\CreateClanRequest;
use App\Modules\Clan\Application\Services\ClanApplicationService;
use App\Modules\Clan\Application\UseCases\AcceptClanInvite;
use App\Modules\Clan\Application\UseCases\AddClanRole;
use App\Modules\Clan\Application\UseCases\CancelClanRequest;
use App\Modules\Clan\Application\UseCases\CreateClan;
use App\Modules\Clan\Application\UseCases\DeclineClanInvite;
use App\Modules\Clan\Application\UseCases\DeleteClanRole;
use App\Modules\Clan\Application\UseCases\GetClanBossPage;
use App\Modules\Clan\Application\UseCases\GetClanCharacteristicsPage;
use App\Modules\Clan\Application\UseCases\GetClanDirectoryPage;
use App\Modules\Clan\Application\UseCases\GetClanIndexPage;
use App\Modules\Clan\Application\UseCases\GetClanInformationPage;
use App\Modules\Clan\Application\UseCases\GetClanLogsPage;
use App\Modules\Clan\Application\UseCases\GetClanMemberPage;
use App\Modules\Clan\Application\UseCases\GetClanMembersFrame;
use App\Modules\Clan\Application\UseCases\GetClanQuestsPage;
use App\Modules\Clan\Application\UseCases\GetClanRolePage;
use App\Modules\Clan\Application\UseCases\GetPublicClanPage;
use App\Modules\Clan\Application\UseCases\InviteToClan;
use App\Modules\Clan\Application\UseCases\KickClanMember;
use App\Modules\Clan\Application\UseCases\LeaveClan;
use App\Modules\Clan\Application\UseCases\SaveClanDescription;
use App\Modules\Clan\Application\UseCases\SaveClanMemberRoles;
use App\Modules\Clan\Application\UseCases\SaveClanNews;
use App\Modules\Clan\Application\UseCases\SaveClanRoles;
use App\Modules\Clan\Domain\Models\Clan;
use App\Modules\Clan\Domain\Models\ClanJoinRequest;
use App\Modules\Clan\Domain\Models\ClanRole;
use App\Modules\Clan\Presentation\ViewData\ClanPage;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class ClanController extends Controller
{
    public function __construct(
        private readonly GetClanMembersFrame $getClanMembersFrame,
        private readonly GetClanIndexPage $getClanIndexPage,
        private readonly GetClanDirectoryPage $getClanDirectoryPage,
        private readonly ClanApplicationService $clanApplicationService,
        private readonly GetClanMemberPage $getClanMemberPage,
        private readonly GetClanRolePage $getClanRolePage,
        private readonly CreateClan $createClan,
        private readonly CancelClanRequest $cancelClanRequest,
        private readonly InviteToClan $inviteToClan,
        private readonly AcceptClanInvite $acceptClanInvite,
        private readonly DeclineClanInvite $declineClanInvite,
        private readonly LeaveClan $leaveClan,
        private readonly KickClanMember $kickClanMember,
        private readonly SaveClanMemberRoles $saveClanMemberRoles,
        private readonly AddClanRole $addClanRole,
        private readonly DeleteClanRole $deleteClanRole,
        private readonly SaveClanRoles $saveClanRoles,
        private readonly GetClanInformationPage $getClanInformationPage,
        private readonly GetClanCharacteristicsPage $getClanCharacteristicsPage,
        private readonly SaveClanDescription $saveClanDescription,
        private readonly SaveClanNews $saveClanNews,
        private readonly GetClanQuestsPage $getClanQuestsPage,
        private readonly GetClanBossPage $getClanBossPage,
        private readonly GetClanLogsPage $getClanLogsPage,
        private readonly GetPublicClanPage $getPublicClanPage,
        private readonly ClanPage $clanPage,
    ) {}

    public function membersFrame(): View
    {
        $page = $this->getClanMembersFrame->execute(Auth::user());

        return view('interface::clan_frame', [
            'members' => $page->members,
            'clan' => $page->clan,
            'tenMinutesAgo' => $page->tenMinutesAgo,
        ]);
    }

    public function publicInfo(Request $request, Clan $clan): View
    {
        $page = $this->getPublicClanPage->execute($clan, $request->query('mode'));

        return view('clan::public', [
            'clan' => $page->clan,
            'mode' => $page->mode,
            'membersCount' => $page->membersCount,
            'levelRank' => $page->levelRank,
            'experienceRank' => $page->experienceRank,
            'members' => $page->members,
            'learnedSkills' => $page->learnedSkills,
            'logs' => $page->logs,
        ]);
    }

    public function index(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user->clanMembership === null && (int) $user->location_id !== 29) {
            session()->flash('message', __('clan.directory.location_required'));

            return redirect()->route('clan.rating');
        }

        $page = $this->getClanIndexPage->execute($user);

        return view('clan::index', [
            'inClan' => $page->inClan,
            'activeQuests' => $page->activeQuests,
            'isLeader' => $page->isLeader,
            'registrarNpc' => $page->registrarNpc,
        ]);
    }

    public function rating(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user->clanMembership !== null) {
            return redirect()->route('clan.member');
        }

        $page = $this->getClanDirectoryPage->execute($user);

        return view('clan::rating', [
            'clans' => $page->clans,
            'applications' => $page->applications,
        ]);
    }

    public function apply(Clan $clan): RedirectResponse
    {
        try {
            $this->clanApplicationService->apply(Auth::user(), $clan);
            session()->flash('message', __('clan.application.submitted'));
        } catch (RuntimeException $exception) {
            session()->flash('message', $exception->getMessage());
        }

        return redirect()->route('clan.rating');
    }

    public function acceptApplication(ClanJoinRequest $application): RedirectResponse|JsonResponse
    {
        return $this->action('clan.member', __('clan.application.accepted'), fn () => $this->clanApplicationService->accept(Auth::user(), $application));
    }

    public function declineApplication(ClanJoinRequest $application): RedirectResponse|JsonResponse
    {
        return $this->action('clan.member', __('clan.application.declined'), fn () => $this->clanApplicationService->decline(Auth::user(), $application));
    }

    public function withdrawApplication(ClanJoinRequest $application): RedirectResponse
    {
        try {
            $this->clanApplicationService->withdraw(Auth::user(), $application);
            session()->flash('message', __('clan.application.withdrawn'));
        } catch (RuntimeException $exception) {
            session()->flash('message', $exception->getMessage());
        }

        return redirect()->route('clan.rating');
    }

    public function member(): View|RedirectResponse|JsonResponse
    {
        try {
            $page = $this->getClanMemberPage->execute(Auth::user());
        } catch (RuntimeException $e) {
            return $this->clanPage->unavailable($e->getMessage());
        }

        return $this->clanPage->respond('member', [
            'clan' => $page->clan,
            'rows' => $page->rows,
            'membership' => $page->membership,
            'allRoles' => $page->allRoles,
            'leaderRole' => $page->leaderRole,
            'onlineCount' => $page->onlineCount,
            'canKick' => $page->canKick,
            'canInvite' => $page->canInvite,
        ]);
    }

    public function role(): View|RedirectResponse|JsonResponse
    {
        try {
            $page = $this->getClanRolePage->execute(Auth::user());
        } catch (RuntimeException $e) {
            return $this->clanPage->unavailable($e->getMessage());
        }

        return $this->clanPage->respond('role', [
            'roles' => $page->roles,
            'permissions' => $page->permissions,
            'canChangePerms' => $page->canChangePerms,
        ]);
    }

    public function store(CreateClanRequest $request): RedirectResponse
    {
        $user = Auth::user();

        if ((int) $user->location_id !== 29) {
            session()->flash('message', __('clan.directory.location_required'));

            return redirect()->route('clan.rating');
        }

        if ($user->clanMembership !== null) {
            session()->flash('message', 'Вы уже состоите в клане.');

            return redirect()->route('clan');
        }

        $this->createClan->execute($user, $request->input('name'), $request->file('logo'));

        session()->flash('message', 'Клан успешно создан!');

        return redirect()->route('clan.member');
    }

    public function cancelRequest(ClanJoinRequest $joinRequest): RedirectResponse|JsonResponse
    {
        return $this->action('clan.member', __('Заявка отменена.'), fn () => $this->cancelClanRequest->execute(Auth::user(), $joinRequest));
    }

    public function invite(Request $request): RedirectResponse|JsonResponse
    {
        return $this->action('clan.member', __('Приглашение в клан отправлено'), fn () => $this->inviteToClan->execute(Auth::user(), $request->input('invite_nick')));
    }

    /** Принятие приглашения из чата (переход по ссылке из iframe чата). */
    public function acceptInvite(Request $request, string $inviteUuid): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $this->acceptClanInvite->execute($user, $inviteUuid);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Вы вступили в клан.']);
            }

            return redirect()->route('game')->with('clan_success', 'Вы вступили в клан.');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->route('game')->with('clan_error', $e->getMessage());
        }
    }

    /** Отклонение приглашения из чата. */
    public function declineInvite(Request $request, string $inviteUuid): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $this->declineClanInvite->execute($user, $inviteUuid);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Приглашение отклонено.']);
            }

            return redirect()->route('game')->with('clan_success', 'Приглашение отклонено.');
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->route('game')->with('clan_error', $e->getMessage());
        }
    }

    public function leaveClan(): RedirectResponse|JsonResponse
    {
        return $this->action('clan', __('Вы покинули клан.'), fn () => $this->leaveClan->execute(Auth::user()), redirectOnSuccess: true);
    }

    public function kickMember(User $target): RedirectResponse|JsonResponse
    {
        return $this->action('clan.member', __('Игрок исключён из клана.'), fn () => $this->kickClanMember->execute(Auth::user(), $target));
    }

    public function saveMemberRoles(Request $request): RedirectResponse|JsonResponse
    {
        return $this->action('clan.member', __('Звания участников сохранены.'), fn () => $this->saveClanMemberRoles->execute(Auth::user(), $request->input('form.mem', [])));
    }

    public function addRole(Request $request): RedirectResponse|JsonResponse
    {
        return $this->action('clan.role', __('Звание добавлено.'), fn () => $this->addClanRole->execute(Auth::user(), $request->input('name')));
    }

    public function deleteRole(ClanRole $role): RedirectResponse|JsonResponse
    {
        return $this->action('clan.role', __('Звание удалено.'), fn () => $this->deleteClanRole->execute(Auth::user(), $role));
    }

    public function saveRoles(Request $request): RedirectResponse|JsonResponse
    {
        return $this->action('clan.role', __('Полномочия сохранены.'), fn () => $this->saveClanRoles->execute(Auth::user(), $request->input('form.grades', [])));
    }

    public function information(): View|RedirectResponse|JsonResponse
    {
        try {
            $page = $this->getClanInformationPage->execute(Auth::user());
        } catch (RuntimeException $e) {
            return $this->clanPage->unavailable($e->getMessage());
        }

        return $this->clanPage->respond('information', [
            'clan' => $page->clan,
            'canChangeNews' => $page->canChangeNews,
        ]);
    }

    public function characteristics(): View|RedirectResponse|JsonResponse
    {
        try {
            $page = $this->getClanCharacteristicsPage->execute(Auth::user());
        } catch (RuntimeException $e) {
            return $this->clanPage->unavailable($e->getMessage());
        }

        return $this->clanPage->respond('characteristics', [
            'clan' => $page->clan,
            'nextLevel' => $page->nextLevel,
            'currentLevelExperience' => $page->currentLevelExperience,
            'experienceToNextLevel' => $page->experienceToNextLevel,
            'progressPercent' => $page->progressPercent,
        ]);
    }

    public function saveDescription(Request $request): RedirectResponse|JsonResponse
    {
        return $this->action('clan.information', __('Описание клана сохранено.'), fn () => $this->saveClanDescription->execute(Auth::user(), $request->input('description', '')));
    }

    public function saveNews(Request $request): RedirectResponse|JsonResponse
    {
        return $this->action('clan.information', __('Новости клана сохранены.'), fn () => $this->saveClanNews->execute(
            Auth::user(),
            $request->input('news_1', ''),
            $request->input('news_2', ''),
            $request->input('news_3', ''),
        ));
    }

    public function quests(): View|RedirectResponse|JsonResponse
    {
        try {
            $page = $this->getClanQuestsPage->execute(Auth::user());
        } catch (RuntimeException $e) {
            return $this->clanPage->unavailable($e->getMessage());
        }

        return $this->clanPage->respond('quests', [
            'clan' => $page->clan,
            'isLeader' => $page->isLeader,
            'activeQuests' => $page->activeQuests,
            'availableQuests' => $page->availableQuests,
            'history' => $page->history,
        ]);
    }

    public function boss(Request $request): View|RedirectResponse|JsonResponse
    {
        try {
            $archiveRunId = $request->integer('run') ?: null;
            $page = $this->getClanBossPage->execute(Auth::user(), $archiveRunId);
        } catch (RuntimeException $e) {
            return $this->clanPage->unavailable($e->getMessage());
        }

        return $this->clanPage->respond('boss', [
            'run' => $page->run,
            'currentState' => $page->currentState,
            'previousBosses' => $page->previousBosses,
            'upcomingBosses' => $page->upcomingBosses,
            'damageRows' => $page->damageRows,
            'hitsLeft' => $page->hitsLeft,
            'personalAvailableAt' => $page->personalAvailableAt,
            'archiveRuns' => $page->archiveRuns,
            'archivedRun' => $page->archivedRun,
            'archivedStages' => $page->archivedStages,
            'archivedDamageRows' => $page->archivedDamageRows,
            'archivedStageDamage' => $page->archivedStageDamage,
            'rewardReceipts' => $page->rewardReceipts,
            'archivedRewardReceipts' => $page->archivedRewardReceipts,
        ]);
    }

    public function logs(Request $request): View|RedirectResponse|JsonResponse
    {
        try {
            $page = $this->getClanLogsPage->execute(
                Auth::user(),
                $request->query('action'),
                $request->query('player'),
            );
        } catch (RuntimeException $e) {
            return $this->clanPage->unavailable($e->getMessage());
        }

        return $this->clanPage->respond('logs', [
            'logs' => $page->logs,
            'actions' => $page->actions,
            'filterAction' => $page->filterAction,
            'filterUser' => $page->filterUser,
        ]);
    }

    private function action(string $route, string $message, callable $operation, bool $redirectOnSuccess = false): RedirectResponse|JsonResponse
    {
        try {
            $operation();
        } catch (RuntimeException $e) {
            return request()->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : redirect()->route($route)->with('message', $e->getMessage());
        }

        if (request()->expectsJson()) {
            if ($redirectOnSuccess) {
                session()->flash('message', $message);
            }

            return response()->json(['message' => $message, 'redirect' => $redirectOnSuccess ? route($route) : null]);
        }

        return redirect()->route($route)->with('message', $message);
    }
}
