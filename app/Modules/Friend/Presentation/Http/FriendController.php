<?php

declare(strict_types=1);

namespace App\Modules\Friend\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Friend\Application\UseCases\AcceptFriend;
use App\Modules\Friend\Application\UseCases\AddEnemy;
use App\Modules\Friend\Application\UseCases\AddFriend;
use App\Modules\Friend\Application\UseCases\AddIgnore;
use App\Modules\Friend\Application\UseCases\DeclineFriend;
use App\Modules\Friend\Application\UseCases\GetFriendsFrame;
use App\Modules\Friend\Application\UseCases\GetFriendsPage;
use App\Modules\Friend\Application\UseCases\RemoveEnemy;
use App\Modules\Friend\Application\UseCases\RemoveFriend;
use App\Modules\Friend\Application\UseCases\RemoveIgnore;
use App\Modules\Friend\Presentation\ViewData\FriendsPageData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FriendController extends Controller
{
    public function __construct(
        private readonly GetFriendsFrame $getFriendsFrame,
        private readonly FriendsPageData $pageData,
        private readonly GetFriendsPage $getFriendsPage,
        private readonly AddFriend $addFriend,
        private readonly AcceptFriend $acceptFriend,
        private readonly DeclineFriend $declineFriend,
        private readonly RemoveFriend $removeFriend,
        private readonly AddEnemy $addEnemy,
        private readonly RemoveEnemy $removeEnemy,
        private readonly AddIgnore $addIgnore,
        private readonly RemoveIgnore $removeIgnore,
    ) {}

    public function friendsFrame(Request $request): View|JsonResponse
    {
        $page = $this->pageData->make($this->getFriendsFrame->execute($request->user()));

        return $request->expectsJson() ? response()->json($page) : view('friend::frame', compact('page'));
    }

    public function index(Request $request): View|JsonResponse
    {
        $page = $this->pageData->make($this->getFriendsPage->execute($request->user()));

        return $request->expectsJson() ? response()->json($page) : view('friend::index', compact('page'));
    }

    public function addFriend(Request $request): RedirectResponse|JsonResponse
    {
        $result = $this->addFriend->execute(auth()->user(), (string) $request->input('name', ''));

        if ($request->expectsJson()) {
            return response()->json(['ok' => $result->ok, 'message' => $result->message]);
        }

        return $this->backWith($result);
    }

    public function acceptFriend(int $relationship): RedirectResponse|JsonResponse
    {
        return $this->backWith($this->acceptFriend->execute(auth()->user(), $relationship));
    }

    public function declineFriend(int $relationship): RedirectResponse|JsonResponse
    {
        return $this->backWith($this->declineFriend->execute(auth()->user(), $relationship));
    }

    public function removeFriend(int $relationship): RedirectResponse|JsonResponse
    {
        return $this->backWith($this->removeFriend->execute(auth()->user(), $relationship));
    }

    public function addEnemy(Request $request): RedirectResponse|JsonResponse
    {
        return $this->backWith($this->addEnemy->execute(auth()->user(), (string) $request->input('name', '')));
    }

    public function removeEnemy(int $relationship): RedirectResponse|JsonResponse
    {
        return $this->backWith($this->removeEnemy->execute(auth()->user(), $relationship));
    }

    public function addIgnore(Request $request): RedirectResponse|JsonResponse
    {
        return $this->backWith($this->addIgnore->execute(auth()->user(), (string) $request->input('name', '')));
    }

    public function removeIgnore(int $relationship): RedirectResponse|JsonResponse
    {
        return $this->backWith($this->removeIgnore->execute(auth()->user(), $relationship));
    }

    private function backWith($result): RedirectResponse|JsonResponse
    {
        if (request()->expectsJson()) {
            return response()->json([
                'ok' => $result->ok,
                'success' => $result->ok,
                'message' => __($result->message),
                'page' => $this->pageData->make($this->getFriendsPage->execute(auth()->user())),
            ]);
        }

        if ($result->message === '') {
            return redirect()->back();
        }

        return redirect()->back()->with($result->flashType, __($result->message));
    }
}
