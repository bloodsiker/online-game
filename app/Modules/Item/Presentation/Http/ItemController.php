<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\GodTreasury\Application\UseCases\OpenHallChest;
use App\Modules\Item\Application\DTOs\UseItemInputDTO;
use App\Modules\Item\Application\Services\ItemService;
use App\Modules\Item\Application\Services\LockpickingService;
use App\Modules\Item\Application\UseCases\DropItem;
use App\Modules\Item\Application\UseCases\EquipItem;
use App\Modules\Item\Application\UseCases\GetChestPage;
use App\Modules\Item\Application\UseCases\GetHandOverPage;
use App\Modules\Item\Application\UseCases\GetItemInfoPage;
use App\Modules\Item\Application\UseCases\GetPickupItemsPage;
use App\Modules\Item\Application\UseCases\HandOverToUser;
use App\Modules\Item\Application\UseCases\OpenChest;
use App\Modules\Item\Application\UseCases\OpenInventoryChest;
use App\Modules\Item\Application\UseCases\PickUpInChest;
use App\Modules\Item\Application\UseCases\UnequipItem;
use App\Modules\Item\Application\UseCases\UseBackpackItem;
use App\Modules\Item\Domain\Exceptions\ChestUnavailableException;
use App\Modules\Item\Domain\Exceptions\ItemUseBlockedException;
use App\Modules\Location\Presentation\ViewData\LocationLoot;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ItemController extends Controller
{
    public function __construct(
        private readonly GetPickupItemsPage $getPickupItemsPage,
        private readonly DropItem $dropItem,
        private readonly GetHandOverPage $getHandOverPage,
        private readonly HandOverToUser $handOverToUser,
        private readonly EquipItem $equipItem,
        private readonly UnequipItem $unequipItem,
        private readonly OpenChest $openChest,
        private readonly GetChestPage $getChestPage,
        private readonly PickUpInChest $pickUpInChest,
        private readonly GetItemInfoPage $getItemInfoPage,
        private readonly LockpickingService $lockpickingService,
        private readonly ItemService $itemService,
    ) {}

    public function pickUp(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();

        $page = LocationLoot::fromPage(page: $this->getPickupItemsPage->execute(user: $user, itemId: $id));

        return $request->expectsJson()
            ? response()->json($page, headers: ['Cache-Control' => 'no-store'])
            : view('item::pickup_items', ['page' => $page]);
    }

    public function dropItem(Request $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->dropItem->execute(
            $user,
            $id,
            $request->integer('c'),
            $request->integer('qty', 0),
        );
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result->ok,
                'message' => $result->message,
                'backpack_update' => $result->backpackUpdate,
            ], $result->ok ? 200 : 422);
        }
        if ($result->message !== '') {
            session()->flash('message', $result->message);
        }

        return redirect()->route('backpack');
    }

    public function handOver(int $id): mixed
    {
        return view('item::hand_over', [
            'page' => $this->getHandOverPage->execute($id),
        ]);
    }

    public function handOverToUser(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();

        return view('item::hand_over', [
            'page' => $this->handOverToUser->execute($user, $id, $request->integer('uid') ?: null),
        ]);
    }

    public function putOn(Request $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->equipItem->execute($user, $id);
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result->ok,
                'message' => $result->message,
                'hotbar_refresh' => $result->hotbarRefresh,
            ], $result->ok ? 200 : 422);
        }

        if ($result->message !== '') {
            session()->flash('message', $result->message);
        } else {
            session()->flash('equip_changed', true);
        }
        if ($result->hotbarRefresh) {
            session()->flash('hotbar_refresh', true);
        }

        return redirect()->back();
    }

    public function putOff(Request $request, int $id): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->unequipItem->execute($user, $id);
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result->ok,
                'message' => $result->message,
                'hotbar_refresh' => $result->hotbarRefresh,
            ], $result->ok ? 200 : 422);
        }

        session()->flash('equip_changed', true);
        if ($result->hotbarRefresh) {
            session()->flash('hotbar_refresh', true);
        }

        return redirect()->back();
    }

    public function openChest(Request $request, int $id, OpenInventoryChest $openInventoryChest): RedirectResponse|JsonResponse
    {
        // Сундуки зала Сокровищницы богов лежат только в подземельях.
        if (Auth::user()?->currentLocation?->dungeon_id !== null && OpenHallChest::isTreasuryChest($id)) {
            return $this->openTreasuryChest($request, $id);
        }

        if ($redirect = $this->lockedChestRedirect($id)) {
            return $request->expectsJson()
                ? response()->json(['redirect_url' => $redirect->getTargetUrl()])
                : $redirect;
        }

        /** @var User $user */
        $user = Auth::user();
        try {
            // Из рюкзака (запрос из интерфейса рюкзака) — сразу в рюкзак и окно с содержимым.
            if ($request->expectsJson() && ($opened = $openInventoryChest->execute($user, $id)) !== null) {
                return response()->json($opened, headers: ['Cache-Control' => 'no-store']);
            }

            $itemId = $this->openChest->execute($user, $id);
        } catch (ChestUnavailableException $unavailable) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $unavailable->getMessage(), 'unavailable' => true], 409);
            }

            return $this->backWithMessage($unavailable->getMessage());
        }

        $destination = route('items.view_chest', ['id' => $itemId]);

        return $request->expectsJson()
            ? response()->json(['redirect_url' => $destination])
            : redirect()->to($destination);
    }

    /** Сундук зала Сокровищницы богов: открывается сразу, добыча — в рюкзак и в окно с сообщением. */
    private function openTreasuryChest(Request $request, int $id): RedirectResponse|JsonResponse
    {
        try {
            $result = app(OpenHallChest::class)->execute(Auth::user(), $id);
        } catch (ChestUnavailableException $unavailable) {
            return $request->expectsJson()
                ? response()->json(['message' => $unavailable->getMessage(), 'unavailable' => true], 409)
                : $this->backWithMessage($unavailable->getMessage());
        }

        return $request->expectsJson()
            ? response()->json(['godTreasury' => $result], headers: ['Cache-Control' => 'no-store'])
            : $this->backWithMessage($result['message']);
    }

    public function viewChest(int $id): mixed
    {
        if ($redirect = $this->lockedChestRedirect($id)) {
            return $redirect;
        }

        /** @var User $user */
        $user = Auth::user();
        if ($this->itemService->accessibleChest($user, $id) === null) {
            return $this->chestGoneRedirect();
        }

        return view('item::chest_items', [
            'page' => $this->getChestPage->execute($user, $id),
        ]);
    }

    public function pickUpInChest(Request $request, int $chest, int $id): mixed
    {
        if ($redirect = $this->lockedChestRedirect($chest)) {
            if ($request->expectsJson()) {
                return response()->json(['redirect_url' => $redirect->getTargetUrl()], 409);
            }

            return $redirect;
        }

        /** @var User $user */
        $user = Auth::user();
        if ($this->itemService->accessibleChest($user, $chest) === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('Сундука здесь уже нет — кто-то успел открыть его раньше вас.'),
                    'unavailable' => true,
                ], 409);
            }

            return $this->chestGoneRedirect();
        }

        $page = $this->pickUpInChest->execute(user: $user, chestId: $chest, itemId: $id);

        return $request->expectsJson()
            ? response()->json($page, headers: ['Cache-Control' => 'no-store'])
            : view('item::chest_items', ['page' => $page]);
    }

    // Публичные страницы (ссылки из библиотеки): гость и боты открывают их без авторизации.
    public function info(int $id): mixed
    {
        /** @var User|null $user */
        $user = Auth::user();

        return view('item::info', [
            'page' => $this->getItemInfoPage->execute($id, $user?->player),
        ]);
    }

    public function infoByShareItem(int $id): mixed
    {
        /** @var User|null $user */
        $user = Auth::user();

        return view('item::info', [
            'page' => $this->getItemInfoPage->executeByShareItemId($id, $user?->player),
        ]);
    }

    private function chestGoneRedirect(): RedirectResponse
    {
        return $this->backWithMessage(__('Сундука здесь уже нет — кто-то успел открыть его раньше вас.'));
    }

    /** Возврат туда, откуда открывали сундук (локация или рюкзак); сообщение покажет модальное окно игры. */
    private function backWithMessage(string $message): RedirectResponse
    {
        $previous = url()->previous();
        $fromChestPage = str_contains(parse_url($previous, PHP_URL_PATH) ?? '', '/items/view-chest/')
            || str_contains(parse_url($previous, PHP_URL_PATH) ?? '', '/items/pickup-chest/');
        $target = $previous === url()->current() || $fromChestPage ? route('take_items') : $previous;

        return redirect()->to($target)->with('message', $message);
    }

    private function lockedChestRedirect(int $chestId): ?RedirectResponse
    {
        if (! $this->lockpickingService->isLockedChest($chestId)) {
            return null;
        }

        return redirect()->route('items.lockpick.show', ['id' => $chestId]);
    }

    public function useItem(Request $request, int $id, UseBackpackItem $useBackpackItem): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $result = $useBackpackItem->execute($user, $id, new UseItemInputDTO(
                targetPlayerId: $request->integer('target_player_id'),
                newName: (string) $request->input('new_name'),
                newRaceId: $request->integer('new_race_id'),
                newAvatarId: $request->integer('new_avatar_id'),
                quantity: $request->integer('quantity', 1),
            ));
        } catch (ItemUseBlockedException $exception) {
            $remainingSeconds = $exception->availableAt !== null
                ? max(0, (int) ceil(now()->diffInSeconds($exception->availableAt, false)))
                : null;

            return response()->json([
                'status' => 'error',
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
                'available_at' => $exception->availableAt?->toIso8601String(),
                'remaining_seconds' => $remainingSeconds,
            ], 422);
        }

        return response()->json($result->payload, $result->status);
    }
}
