<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Battle\Application\DTOs\AttackResultDTO;
use App\Modules\Battle\Application\Services\Combat\BattleEffectService;
use App\Modules\GodTreasury\Application\UseCases\ChargeGodRune;
use App\Modules\GodTreasury\Application\UseCases\EnterGodTreasury;
use App\Modules\GodTreasury\Application\UseCases\OpenHallChest;
use App\Modules\Influence\Application\Services\MapInfluenceRequirementService;
use App\Modules\Item\Application\ItemEffect\ItemEffectStrategyFactory;
use App\Modules\Item\Application\ItemEffect\Strategies\ExpandWarehouseStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\GrantPremiumStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\GrantReputationStrategy;
use App\Modules\Item\Application\ItemEffect\Strategies\RespecStatsStrategy;
use App\Modules\Item\Application\Services\ItemService;
use App\Modules\Item\Application\Services\ItemUsagePolicyService;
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
use App\Modules\Item\Application\UseCases\TeleportByItem;
use App\Modules\Item\Application\UseCases\UnequipItem;
use App\Modules\Item\Domain\Exceptions\ChestUnavailableException;
use App\Modules\Item\Domain\Exceptions\ItemUseBlockedException;
use App\Modules\Location\Domain\Contracts\LocationReadRepository;
use App\Modules\Location\Presentation\ViewData\LocationLoot;
use App\Modules\Player\Domain\Events\PlayerChangeStat;
use App\Modules\Player\Application\Services\PlayerRevivalService;
use App\Modules\Player\Application\Services\PlayerStatService;
use App\Modules\Player\Infrastructure\Persistence\Models\Player;
use App\Modules\Quest\Application\Services\QuestProgressService;
use App\Modules\Race\Infrastructure\Persistence\Models\Race;
use App\Modules\Race\Infrastructure\Persistence\Models\RaceAvatar;
use App\Modules\Share\Domain\Enums\ItemEffectType;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\Structure\Prison\Application\Services\DetentionService;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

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
        private readonly PlayerStatService $statService,
        private readonly BattleEffectService $battleEffectService,
        private readonly LocationReadRepository $locationReadRepository,
        private readonly PlayerRevivalService $revivalService,
        private readonly ItemUsagePolicyService $itemUsagePolicyService,
        private readonly LockpickingService $lockpickingService,
        private readonly QuestProgressService $questProgressService,
        private readonly DetentionService $detentionService,
        private readonly TeleportByItem $teleportByItem,
        private readonly ChargeGodRune $chargeGodRune,
        private readonly EnterGodTreasury $enterGodTreasury,
        private readonly ItemService $itemService,
        private readonly ?MapInfluenceRequirementService $influenceRequirements = null,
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

    public function useItem(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $targetId = $request->integer('target_player_id');
        $targetOwnerId = $targetId > 0 ? Player::query()->whereKey($targetId)->value('user_id') : null;

        try {
            return DB::transaction(fn (): JsonResponse => $this->performUseItem($request, $id, $user, $targetOwnerId), attempts: 3);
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
    }

    private function performUseItem(Request $request, int $id, User $actor, ?int $targetOwnerId): JsonResponse
    {
        $users = collect([$actor->id, $targetOwnerId])->filter()->unique()->sort()->mapWithKeys(
            fn ($userId): array => [$userId => User::without('player')->whereKey($userId)->lockForUpdate()->first()],
        );
        $user = $users->get($actor->id);
        abort_unless($user?->player_id !== null, 404);
        $targetUser = $users->get($targetOwnerId);
        $players = collect([$user->player_id, $targetUser?->player_id])->filter()->unique()->sort()->mapWithKeys(
            fn ($playerId): array => [$playerId => Player::query()->whereKey($playerId)->lockForUpdate()->first()],
        );
        $player = $players->get($user->player_id);
        abort_unless($player !== null && (int) $player->user_id === (int) $user->id, 404);
        $player->setRelation('user', $user);
        $user->setRelation('player', $player);

        $backpack = Backpack::with(['item.itemInfo.effects.targetItem', 'item.itemInfo.buffs.effect', 'item.itemInfo.debuffs.effect'])
            ->where('user_id', $user->id)
            ->where('item_id', $id)
            ->where('equipped', 0)
            ->lockForUpdate()
            ->first();

        if (! $backpack) {
            return response()->json(['status' => 'error', 'message' => __('Предмет не найден.')], 422);
        }

        if ($backpack->item->itemInfo->type === ShareItemType::CONTAINER) {
            return response()->json(['status' => 'error', 'message' => __('item-container.open_from_backpack')], 422);
        }

        $gate = $this->locationReadRepository->findTeleportUseGate(
            (int) $backpack->item->share_item_id,
            (int) $user->location_id,
        );

        if ($gate !== null) {
            if ($detentionMessage = $this->detentionService->blockLeaving($user)) {
                return response()->json(['status' => 'error', 'message' => $detentionMessage], 403);
            }

            if ($this->influenceRequirements !== null && ! $this->influenceRequirements->allowsLocationGate($user->id, $gate->id)) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Недостаточно влияния для прохода.'),
                ], 422);
            }

            $questUsePlan = $this->questProgressService->prepareItemUse(
                $player,
                (int) $backpack->item->share_item_id,
            );
            $this->itemUsagePolicyService->reserveUse($player, $backpack->item->itemInfo);

            $questUse = $this->questProgressService->progressPreparedItemUse($questUsePlan);

            $user->prev_location_id = $user->location_id;
            $user->location_id = $gate->to_location_id;
            $user->save();

            $removed = false;
            $newCount = $backpack->count;
            if ($gate->consume_item) {
                ['removed' => $removed, 'count' => $newCount] = $this->consumeBackpackItem($backpack);
            }

            return response()->json([
                'status' => 'success',
                'removed' => $removed,
                'count' => $newCount,
                'teleport_url' => route('location'),
                'message' => $questUse['messages'][0] ?? null,
                'quest_messages' => $questUse['messages'],
            ]);
        }

        $effectTypes = $backpack->item->itemInfo->effects->pluck('effect_type');
        if ($effectTypes->contains(ItemEffectType::CHARGE_GOD_RUNE)) {
            $charged = $this->chargeGodRune->execute($user, $backpack);
            $left = (int) (Backpack::query()->whereKey($backpack->id)->value('count') ?? 0);

            return response()->json([
                'status' => 'success',
                'removed' => $left === 0,
                'count' => $left,
                'inventory_changed' => true,
                'message' => __('Руна заряжена: :name.', ['name' => $charged->name]),
            ]);
        }
        if ($effectTypes->contains(ItemEffectType::OPEN_GOD_TREASURY)) {
            $this->enterGodTreasury->execute($user, $player, $backpack);
            $left = (int) (Backpack::query()->whereKey($backpack->id)->value('count') ?? 0);

            return response()->json([
                'status' => 'success',
                'removed' => $left === 0,
                'count' => $left,
                'teleport_url' => route('location'),
            ]);
        }

        $teleportEffect = $backpack->item->itemInfo->effects->first(
            fn ($e) => $e->effect_type === ItemEffectType::TELEPORT_LOCATION
        );
        if ($teleportEffect !== null) {
            $this->teleportByItem->execute($user, $player, $backpack->item->itemInfo, (int) $teleportEffect->value);

            return response()->json([
                'status' => 'success',
                'removed' => false,
                'count' => (int) $backpack->count,
                'teleport_url' => route('location'),
            ]);
        }

        $instantEffects = $backpack->item->itemInfo->effects->filter(
            fn ($e) => $e->effect_type->isInstant()
        );
        $itemBuffs = $backpack->item->itemInfo->buffs;
        $itemDebuffs = $backpack->item->itemInfo->debuffs;
        $isRenameCert = $backpack->item->itemInfo->effects->contains(
            fn ($e) => $e->effect_type === ItemEffectType::RENAME_NAME
        );
        $isChangeRaceCert = $backpack->item->itemInfo->effects->contains(
            fn ($e) => $e->effect_type === ItemEffectType::CHANGE_RACE
        );
        $isChangeAvatarCert = $backpack->item->itemInfo->effects->contains(
            fn ($e) => $e->effect_type === ItemEffectType::CHANGE_AVATAR
        );
        $hasRegularEffect = $instantEffects->isNotEmpty() || $itemBuffs->isNotEmpty() || $itemDebuffs->isNotEmpty() || $isRenameCert || $isChangeRaceCert || $isChangeAvatarCert;
        $questUsePlan = $this->questProgressService->prepareItemUse(
            $player,
            (int) $backpack->item->share_item_id,
        );

        if (! $hasRegularEffect && $questUsePlan === []) {
            return response()->json([
                'status' => 'error',
                'message' => __('Этот предмет нельзя использовать здесь.'),
            ], 422);
        }

        $restoresLostExp = $instantEffects->contains(
            fn ($e) => $e->effect_type === ItemEffectType::RESTORE_LOST_EXP
        );
        $revivalEffectId = null;
        if ($restoresLostExp) {
            $revivalActive = $this->revivalService->findActiveRedeemable($player);
            if ($revivalActive === null) {
                // Проверяем здесь, а не только внутри стратегии: предмет
                // многоразовый, и заряд не должен списываться впустую.
                return response()->json([
                    'status' => 'error',
                    'message' => __('Эффект «Возрождение» неактивен — потерянного при смерти опыта для возврата нет.'),
                ], 422);
            }

            // Берём id до апдейта: стратегия сама удаляет строку эффекта,
            // а фронту нужно знать, какую иконку снять из effectsContainer.
            $revivalEffectId = $revivalActive->frontendId();
        }

        $target = null;
        if ($itemDebuffs->isNotEmpty()) {
            $target = $players->get($targetUser?->player_id);
            if ($target === null || (int) $target->id !== $request->integer('target_player_id')
                || (int) $target->id === (int) $player->id
                || (int) $target->user_id !== (int) $targetUser->id
                || (int) $targetUser->location_id !== (int) $user->location_id
                || $targetUser->last_online_at === null
                || $targetUser->last_online_at->lt(now()->subMinutes((int) config('game.online_timeout_minutes', 30)))) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Выберите другого игрока в вашей локации.'),
                ], 422);
            }
            $target->setRelation('user', $targetUser);
            $targetUser->setRelation('player', $target);
        }

        $newName = null;
        if ($isRenameCert) {
            $validator = Validator::make(
                ['name' => trim((string) $request->input('new_name'))],
                ['name' => ['required', 'string', 'min:3', 'max:50', 'unique:users,name,'.$user->id]],
                [
                    'name.required' => __('Введите новое имя.'),
                    'name.min' => __('Имя должно быть не менее :min символов.'),
                    'name.max' => __('Имя должно быть не более :max символов.'),
                    'name.unique' => __('Такое имя уже занято.'),
                ],
            );

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first('name'),
                ], 422);
            }

            $newName = $validator->validated()['name'];
        }

        $newRace = null;
        if ($isChangeRaceCert) {
            $newRaceId = $request->integer('new_race_id');
            $newRace = Race::query()->find($newRaceId);

            if ($newRace === null) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Выберите расу.'),
                ], 422);
            }

            if ((int) $newRace->id === (int) $player->race_id) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Это уже ваша текущая раса.'),
                ], 422);
            }
        }

        $newAvatar = null;
        if ($isChangeAvatarCert) {
            $newAvatarId = $request->integer('new_avatar_id');
            $newAvatar = RaceAvatar::query()
                ->where('race_id', $player->race_id)
                ->where('sex', (string) $user->profile?->sex)
                ->find($newAvatarId);

            if ($newAvatar === null) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Выберите аватар вашей расы и пола.'),
                ], 422);
            }

            if (public_media_path((string) $user->profile?->avatar) === $newAvatar->image_path) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Это уже ваш текущий аватар.'),
                ], 422);
            }
        }

        $this->itemUsagePolicyService->reserveUse($player, $backpack->item->itemInfo);

        $questUse = $this->questProgressService->progressPreparedItemUse($questUsePlan);

        $stats = $this->statService->resolve($player);
        $expBefore = (int) $player->exp;
        $freeStatsBefore = (int) $player->free_stats;
        $respecsStats = $instantEffects->contains(
            fn ($e) => $e->effect_type === ItemEffectType::RESPEC_STATS
        );

        // Eternum и подобные: можно использовать сразу несколько штук из стопки.
        $bulkQuantity = $instantEffects->isNotEmpty()
            && $instantEffects->every(fn ($e) => $e->effect_type->supportsBulkUse())
            && $itemBuffs->isEmpty() && $itemDebuffs->isEmpty()
            ? max(1, min($request->integer('quantity', 1), (int) $backpack->count))
            : 1;
        $reputationGranted = 0;
        $premiumGrant = null;
        $warehouseExpansion = null;

        foreach ($instantEffects as $effectModel) {
            $effect = $effectModel->toValueObject();
            $strategy = ItemEffectStrategyFactory::make($effect->type);
            if ($strategy instanceof GrantReputationStrategy) {
                $reputationGranted += $strategy->grant($player, $effect, $bulkQuantity, (string) $backpack->item->itemInfo->name);

                continue;
            }
            if ($strategy instanceof GrantPremiumStrategy) {
                $premiumGrant = $strategy->grant($player, $effect);

                continue;
            }
            if ($strategy instanceof ExpandWarehouseStrategy) {
                $expansion = $strategy->expand($player, $effect);
                $warehouseExpansion = [
                    'added' => ($warehouseExpansion['added'] ?? 0) + $expansion['added'],
                    'capacity' => $expansion['capacity'],
                    'max' => $expansion['max'],
                ];

                continue;
            }
            $strategy->apply($player, $effect, $stats->getHpMax(), $stats->getMpMax());
        }

        // «Свиток перерождения»: после сброса характеристик снимаем всю экипировку — прежние требования
        // предметов к статам больше не выполняются, игрок надевает вещи заново под новую раскладку.
        $unequippedAll = false;
        if ($respecsStats && (int) $player->free_stats > $freeStatsBefore) {
            Backpack::query()
                ->where('user_id', $user->id)
                ->where('equipped', 1)
                ->pluck('item_id')
                ->each(fn (int $equippedItemId) => $this->unequipItem->execute($user, $equippedItemId));
            $unequippedAll = true;
        }

        $effectResult = new AttackResultDTO;
        foreach ($itemBuffs as $itemBuff) {
            $this->battleEffectService->applyEffectToPlayer(
                $itemBuff->effect,
                $player,
                null,
                $effectResult,
                $itemBuff->duration_seconds,
            );
        }

        foreach ($itemDebuffs as $itemDebuff) {
            $this->battleEffectService->applyEffectToPlayer(
                $itemDebuff->effect,
                $target,
                null,
                $effectResult,
                $itemDebuff->duration_seconds,
            );
        }

        if ($newName !== null) {
            $user->name = $newName;
            $user->save();
        }

        $raceChangeRefund = 0;
        if ($newRace !== null) {
            // Та же формула, что и RespecStatsStrategy: старый расовый прирост
            // вычитается из текущих статов, остаток (вложенное игроком) уходит
            // в свободные очки, после чего статы стартуют с базы новой расы.
            $oldRace = $player->race;
            $levelsGained = max(0, $player->lvl - 1);

            foreach (RespecStatsStrategy::STATS as $stat) {
                $oldRaceGrowth = (float) ($oldRace?->{$stat} ?? 0) * $levelsGained;
                $oldBaseline = RespecStatsStrategy::STARTING_VALUE + $oldRaceGrowth;
                $allocated = max(0.0, (float) $player->{$stat} - $oldBaseline);
                $raceChangeRefund += (int) round($allocated);

                $newRaceGrowth = (float) $newRace->{$stat} * $levelsGained;
                $player->{$stat} = RespecStatsStrategy::STARTING_VALUE + $newRaceGrowth;
            }

            $player->race_id = $newRace->id;
            $player->free_stats += $raceChangeRefund;
            $player->save();

            event(new PlayerChangeStat($player, restoreResources: false));
        }

        if ($newAvatar !== null) {
            $profile = $user->profile ?? $user->profile()->create([]);
            $profile->avatar = $newAvatar->image_path;
            $profile->save();
        }

        // Механизм (PRODUCE_ITEM) остаётся в рюкзаке — частоту ограничивает лимит использования.
        $keepsItem = $instantEffects->contains(fn ($e) => $e->effect_type->keepsItem());
        // Механизм выдал новые предметы — фронту нужно перерисовать рюкзак.
        $changesInventory = $instantEffects->contains(fn ($e) => $e->effect_type === ItemEffectType::PRODUCE_ITEM);

        if ($bulkQuantity > 1) {
            ['removed' => $removed, 'count' => $newCount] = $this->consumeBackpackStack($backpack, $bulkQuantity);
        } elseif (! $keepsItem && ($hasRegularEffect || $questUse['consume'])) {
            ['removed' => $removed, 'count' => $newCount] = $this->consumeBackpackItem($backpack);
        } else {
            $removed = false;
            $newCount = (int) $backpack->count;
        }

        $player->refresh();
        $stats = $this->statService->resolve($player);
        $expRestored = $restoresLostExp ? max(0, (int) $player->exp - $expBefore) : 0;
        $freeStatsRefunded = $respecsStats ? max(0, (int) $player->free_stats - $freeStatsBefore) : 0;
        $diamondsCredited = (int) $instantEffects->filter(
            fn ($effect) => $effect->effect_type === ItemEffectType::GRANT_DIAMONDS,
        )->sum('value');
        if ($diamondsCredited > 0) {
            $user->refresh();
        }

        return response()->json([
            'status' => 'success',
            'removed' => $removed,
            'count' => $newCount,
            'hp_now' => $player->hp_now,
            'hp_max' => $stats->getHpMax(),
            'mp_now' => $player->mp_now,
            'mp_max' => $stats->getMpMax(),
            'lvl' => $player->lvl,
            'experience' => $player->getPercentExp(),
            'exp_restored' => $expRestored,
            'free_stats_refunded' => $freeStatsRefunded,
            ...($diamondsCredited > 0 ? ['diamond' => (float) $user->diamond, 'diamonds_credited' => $diamondsCredited] : []),
            'new_name' => $newName,
            'new_race' => $newRace?->name,
            'new_avatar_url' => $newAvatar?->image_url,
            ...($changesInventory || $unequippedAll ? ['reload_backpack' => true] : []),
            // «Сфера премиума»: после применения открываем страницу статуса премиума.
            ...($premiumGrant !== null ? ['open_url' => route('premium.status', absolute: false)] : []),
            ...($warehouseExpansion !== null ? ['warehouse_capacity' => $warehouseExpansion['capacity'], 'warehouse_added' => $warehouseExpansion['added']] : []),
            'message' => match (true) {
                $diamondsCredited > 0 => __('На ваш счёт начислено :amount бриллиантов.', ['amount' => $diamondsCredited]),
                $changesInventory => $this->inventoryChangeMessage($instantEffects),
                $reputationGranted > 0 => __('Получено репутации: +:points.', ['points' => $reputationGranted]),
                $premiumGrant !== null => __('Премиум :level уровня активен до :date.', [
                    'level' => $premiumGrant['level'],
                    'date' => $premiumGrant['expires_at']->format('d.m.Y H:i'),
                ]),
                $warehouseExpansion !== null => __('Личное хранилище расширено на :added ячеек. Теперь доступно: :capacity.', [
                    'added' => $warehouseExpansion['added'],
                    'capacity' => $warehouseExpansion['capacity'],
                ]),
                $newName !== null => sprintf(__('Имя изменено на «%s».'), $newName),
                $newRace !== null => sprintf(
                    __('Раса изменена на «%s»! Возвращено свободных очков для распределения: %d.'),
                    $newRace->name,
                    $raceChangeRefund,
                ),
                $newAvatar !== null => __('Аватар изменён.'),
                $expRestored > 0 => sprintf(__('Возвращено потерянного опыта: %s.'), number_format($expRestored, 0, '.', ' ')),
                $freeStatsRefunded > 0 => sprintf(
                    __('Характеристики сброшены! Возвращено свободных очков для распределения: %d. Расовый прирост не затронут. Все предметы сняты.'),
                    $freeStatsRefunded,
                ),
                default => $questUse['messages'][0] ?? null,
            },
            'quest_messages' => $questUse['messages'],
            'blessings' => array_map(
                static fn ($effect): array => $effect->toArray(),
                $effectResult->getPlayerEffects(),
            ),
            // Иконки effectsContainer на странице героя, которые нужно снять
            // сразу, не дожидаясь ближайшего heartbeat — см. RestoreLostExpStrategy.
            'removed_effects' => $revivalEffectId !== null && $expRestored > 0
                ? [$revivalEffectId]
                : [],
        ]);
    }

    /** @return array{removed: bool, count: int} */
    /** Сообщение для механизма: что именно получено. */
    private function inventoryChangeMessage(Collection $instantEffects): string
    {
        return $instantEffects
            ->filter(fn ($e) => $e->effect_type === ItemEffectType::PRODUCE_ITEM)
            ->map(fn ($e): string => __('Получено: :item × :count.', ['item' => (string) $e->targetItem?->name, 'count' => (int) $e->value]))
            ->implode(' ');
    }

    /**
     * Списание нескольких штук стакающегося предмета за одно использование (Eternum).
     *
     * @return array{removed: bool, count: int}
     */
    private function consumeBackpackStack(Backpack $backpack, int $quantity): array
    {
        if ((int) $backpack->count <= $quantity) {
            $backpack->delete();

            return ['removed' => true, 'count' => 0];
        }

        $backpack->decrement('count', $quantity);

        return ['removed' => false, 'count' => (int) $backpack->count];
    }

    private function consumeBackpackItem(Backpack $backpack): array
    {
        $item = $backpack->item;
        $configuredUses = max(0, (int) $item->itemInfo->count_use);

        if ($configuredUses > 0) {
            $currentUses = (int) $item->count_use > 0
                ? (int) $item->count_use
                : $configuredUses;
            $item->count_use = $currentUses - 1;

            if ($item->count_use > 0) {
                $item->save();

                return ['removed' => false, 'count' => (int) $item->count_use];
            }

            if ($backpack->count > 1) {
                $backpack->decrement('count');
                $item->count_use = $configuredUses;
                $item->save();

                return ['removed' => false, 'count' => $configuredUses];
            }

            $backpack->delete();

            return ['removed' => true, 'count' => 0];
        }

        if ($backpack->count <= 1) {
            $backpack->delete();

            return ['removed' => true, 'count' => 0];
        }

        $backpack->decrement('count');

        return ['removed' => false, 'count' => (int) $backpack->count];
    }
}
