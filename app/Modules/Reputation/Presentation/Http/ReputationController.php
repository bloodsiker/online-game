<?php

declare(strict_types=1);

namespace App\Modules\Reputation\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Reputation\Application\Services\ReputationShopCartService;
use App\Modules\Reputation\Application\UseCases\AddReputationCartItem;
use App\Modules\Reputation\Application\UseCases\DeclineReputationQuest;
use App\Modules\Reputation\Application\UseCases\GetReputationListPage;
use App\Modules\Reputation\Application\UseCases\GetReputationPage;
use App\Modules\Reputation\Application\UseCases\GetReputationShopPage;
use App\Modules\Reputation\Application\UseCases\PurchaseReputationCart;
use App\Modules\Reputation\Application\UseCases\TakeReputationQuest;
use App\Modules\Reputation\Presentation\Services\ReputationPagePresenter;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Shop\Presentation\Http\ShopResponse;
use App\Modules\Structure\Shop\Presentation\ViewData\ShopPagePayload;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReputationController extends Controller
{
    public function __construct(
        private readonly GetReputationListPage $getReputationListPage,
        private readonly GetReputationPage $getReputationPage,
        private readonly TakeReputationQuest $takeReputationQuest,
        private readonly DeclineReputationQuest $declineReputationQuest,
        private readonly GetReputationShopPage $getReputationShopPage,
        private readonly AddReputationCartItem $addReputationCartItem,
        private readonly PurchaseReputationCart $purchaseReputationCart,
        private readonly ReputationShopCartService $cartService,
        private readonly ShopPagePayload $payload,
        private readonly ReputationPagePresenter $presenter,
    ) {}

    public function list(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $page = $this->getReputationListPage->execute($user->player);

        return $request->boolean('plain') && ! $request->expectsJson()
            ? view('reputation::list', compact('page'))
            : $this->vuePage($request, $this->presenter->listing($page));
    }

    public function index(int $id, Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $page = $this->getReputationPage->execute($user, $id);

        return $request->boolean('plain') && ! $request->expectsJson()
            ? view('reputation::index', compact('page'))
            : $this->vuePage($request, $this->presenter->detail($page));
    }

    private function vuePage(Request $request, array $payload): View|JsonResponse
    {
        return $request->expectsJson() ? response()->json($payload, 200, ['Cache-Control' => 'no-store']) : view('game-pages.vue', [
            'title' => $payload['title'],
            'entry' => 'resources/js/reputation/app.js',
            'payload' => $payload,
            'navigation' => 'player::partials.tabs',
            'navigationData' => ['group' => 'reputation'],
        ]);
    }

    public function take(int $id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->takeReputationQuest->execute($user, $id);

        return redirect()->route('reputation.index', $id)
            ->with($result->ok ? 'rep_success' : 'rep_error', $result->message);
    }

    public function decline(int $id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $npcId = $this->declineReputationQuest->execute($user, $id);

        return redirect()->route('npc', $npcId);
    }

    public function shop(int $id, Request $request): View|RedirectResponse|JsonResponse
    {
        $structure = Structure::where('reputation_id', $id)->where('type', Structure::TYPE_SHOP)->first();
        if ($structure !== null) {
            return redirect()->route('shop', ['id' => $structure->id, 'category_id' => $request->integer('category_id') ?: null]);
        }

        /** @var User $user */
        $user = Auth::user();
        $categoryId = $request->has('category_id') ? $request->integer('category_id') : null;

        $page = $this->getReputationShopPage->execute($user, $id, $categoryId);

        return ShopResponse::page($request, 'reputation::shop', $this->payload->reputation($user, $page));
    }

    public function addCart(int $id, Request $request): RedirectResponse|JsonResponse
    {
        $structure = Structure::where('reputation_id', $id)->where('type', Structure::TYPE_SHOP)->first();
        if ($structure !== null) {
            return redirect()->route('shop', ['id' => $structure->id, 'category_id' => $request->integer('category_id') ?: null]);
        }

        /** @var User $user */
        $user = Auth::user();
        $result = $this->addReputationCartItem->execute(
            $user,
            $id,
            $request->integer('shop_item_id'),
            $request->integer('quantity', 1),
        );

        if ($request->expectsJson()) {
            return ShopResponse::action($result->ok, $result->message);
        }

        $redirect = redirect()->back();
        if (! $result->ok) {
            $redirect->with('shop_error', $result->message);
        }

        return $redirect;
    }

    public function updateCart(int $id, Request $request): JsonResponse
    {
        $data = $request->validate([
            'shop_item_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);
        $user = $request->user();
        $this->cartService->updateQuantity($user, $id, (int) $data['shop_item_id'], (int) $data['quantity']);

        return response()->json(['cart' => $this->payload->reputationCart($id, $this->cartService->getCart($user, $id))]);
    }

    public function deleteCart(int $id, int $cartId): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->cartService->removeItem($user, $cartId, $id);

        return request()->expectsJson() ? ShopResponse::action() : redirect()->back();
    }

    public function clearCart(int $id): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->cartService->clearCart($user, $id);

        return request()->expectsJson() ? ShopResponse::action() : redirect()->back();
    }

    public function buy(int $id): RedirectResponse|JsonResponse
    {
        $structure = Structure::where('reputation_id', $id)->where('type', Structure::TYPE_SHOP)->first();
        if ($structure !== null) {
            return redirect()->route('shop', ['id' => $structure->id, 'category_id' => request()->integer('category_id') ?: null]);
        }

        /** @var User $user */
        $user = Auth::user();
        $result = $this->purchaseReputationCart->execute($user, $id);

        if (request()->expectsJson()) {
            return ShopResponse::action($result->ok, $result->message);
        }

        return redirect()->route('reputation.shop', $id)
            ->with($result->ok ? 'shop_success' : 'shop_error', $result->message);
    }
}
