<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Structure\Blacksmith\Application\DTOs\BreakItemDTO;
use App\Modules\Structure\Blacksmith\Application\DTOs\CraftItemDTO;
use App\Modules\Structure\Blacksmith\Application\DTOs\TransferUpgradeDTO;
use App\Modules\Structure\Blacksmith\Application\DTOs\UpgradeItemDTO;
use App\Modules\Structure\Blacksmith\Application\UseCases\BreakItem;
use App\Modules\Structure\Blacksmith\Application\UseCases\CraftItem;
use App\Modules\Structure\Blacksmith\Application\UseCases\GetArtifactUpgradePage;
use App\Modules\Structure\Blacksmith\Application\UseCases\GetBreakPage;
use App\Modules\Structure\Blacksmith\Application\UseCases\GetKraftPage;
use App\Modules\Structure\Blacksmith\Application\UseCases\GetRarityUpgradePage;
use App\Modules\Structure\Blacksmith\Application\UseCases\GetUpgradePage;
use App\Modules\Structure\Blacksmith\Application\UseCases\GetUpgradeTransferPage;
use App\Modules\Structure\Blacksmith\Application\UseCases\SharpenArtifact;
use App\Modules\Structure\Blacksmith\Application\UseCases\TransferUpgrade;
use App\Modules\Structure\Blacksmith\Application\UseCases\UpgradeItem;
use App\Modules\Structure\Blacksmith\Application\UseCases\UpgradeItemRarity;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BlacksmithController extends Controller
{
    public function __construct(
        private readonly GetKraftPage $getKraftPage,
        private readonly CraftItem $craftItem,
        private readonly GetBreakPage $getBreakPage,
        private readonly BreakItem $breakItem,
        private readonly GetUpgradePage $getUpgradePage,
        private readonly UpgradeItem $upgradeItem,
        private readonly GetRarityUpgradePage $getRarityUpgradePage,
        private readonly UpgradeItemRarity $upgradeItemRarity,
        private readonly GetUpgradeTransferPage $getUpgradeTransferPage,
        private readonly TransferUpgrade $transferUpgrade,
        private readonly GetArtifactUpgradePage $getArtifactUpgradePage,
    ) {}

    public function index(Request $request, mixed $id): mixed
    {
        $request->validate(['section' => ['sometimes', 'in:craft,artifacts,artifact-upgrade']]);
        /** @var User $user */
        $user = Auth::user();
        if ($request->query('section') === 'artifact-upgrade') {
            return view('blacksmith::kraft', [
                ...$this->getArtifactUpgradePage->execute($user, (int) $id),
                'recipes' => [], 'resources' => [], 'assemblies' => [], 'craftSection' => 'artifact-upgrade',
            ]);
        }
        $page = $this->getKraftPage->execute($user, (int) $id);

        return view('blacksmith::kraft', [
            'blacksmith' => $page->blacksmith,
            'user' => $user,
            'recipes' => $page->recipes,
            'resources' => $page->resources,
            'itemTooltipScript' => $page->itemTooltipScript,
            'assemblies' => $page->assemblies,
            'craftSection' => $request->query('section', 'craft'),
        ]);
    }

    public function sharpenArtifact(
        Request $request,
        int $id,
        SharpenArtifact $sharpen,
    ): RedirectResponse {
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'min:1'],
            'expected_level' => ['required', 'integer', 'min:0'],
        ]);
        $sharpen->execute(
            user: $request->user(),
            structureId: $id,
            itemId: (int) $data['item_id'],
            expectedLevel: (int) $data['expected_level'],
        );

        return redirect()->route('blacksmith', ['id' => $id, 'section' => 'artifact-upgrade']);
    }

    public function kraftItem(Request $request, mixed $id): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $result = $this->craftItem->execute(new CraftItemDTO($user, (int) $id));
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result->ok,
                'success' => $result->success,
                'message' => $result->message,
                'crafted_share_item_id' => $result->craftedShareItemId,
            ], $result->ok ? 200 : 422);
        }
        session()->flash('message', $result->message);

        return redirect()->back();
    }

    /** Сборка рецепта со случайным результатом (осколки -> случайный арт), см. _artifact-assemblies.blade.php. */
    public function breakItem(mixed $id, Request $request): mixed
    {
        /** @var User $user */
        $user = Auth::user();

        if ($request->isMethod('POST')) {
            $data = $request->validate(['iid' => ['required', 'integer', 'min:1']]);
            $result = $this->breakItem->execute(
                new BreakItemDTO(
                    user: $user,
                    blacksmithId: (int) $id,
                    itemId: (int) $data['iid'],
                ),
            );
            session()->flash('message', $result->message);

            return redirect()->route('blacksmith.break', ['id' => $id]);
        }

        $page = $this->getBreakPage->execute($user, (int) $id);

        return view('blacksmith::break', [
            'blacksmith' => $page->blacksmith,
            'user' => $user,
            'items' => $page->items,
            'crystal' => $page->crystal,
            'itemTooltipScript' => $page->itemTooltipScript,
        ]);
    }

    public function upgrade(Request $request, int $id): View
    {
        /** @var User $user */
        $user = Auth::user();
        $page = $this->getUpgradePage->execute($user, $id);

        return view('blacksmith::upgrade', [
            'blacksmith' => $page->blacksmith,
            'user' => $user,
            'player' => $page->player,
            'playerDecorator' => $page->playerDecorator,
            'items' => $page->items,
            'baseScrolls' => $page->baseScrolls,
            'bonusScrolls' => $page->bonusScrolls,
            'itemTooltipScript' => $page->itemTooltipScript,
            'maxUpgradeLevel' => $page->maxLevel,
        ]);
    }

    public function upgradeProcess(Request $request, int $id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'item_id' => 'required|integer',
            'base_scroll_id' => 'required|integer',
            'bonus_scroll_id' => 'nullable|integer',
        ]);

        $result = $this->upgradeItem->execute(
            new UpgradeItemDTO(
                user: $user,
                itemId: $request->integer('item_id'),
                baseScrollId: $request->integer('base_scroll_id'),
                bonusScrollId: $request->filled('bonus_scroll_id') ? $request->integer('bonus_scroll_id') : null,
            ),
        );

        session()->flash('message', $result->message);
        session()->flash('upgrade_success', $result->success);
        session()->flash('upgrade_destroyed', $result->destroyed);

        return redirect()->route('blacksmith.upgrade', ['id' => $id]);
    }

    public function rarityUpgrade(int $id): View
    {
        /** @var User $user */
        $user = Auth::user();
        $page = $this->getRarityUpgradePage->execute($user, $id);

        return view('blacksmith::rarity-upgrade', [
            'blacksmith' => $page->blacksmith,
            'user' => $user,
            'items' => $page->items,
            'itemTooltipScript' => $page->itemTooltipScript,
        ]);
    }

    public function rarityUpgradeProcess(Request $request, int $id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $request->validate(['item_id' => ['required', 'integer']]);

        $result = $this->upgradeItemRarity->execute($user, $id, $request->integer('item_id'));
        session()->flash('message', $result->message);
        session()->flash('rarity_upgrade_success', $result->success);

        return redirect()->route('blacksmith.rarity_upgrade', ['id' => $id]);
    }

    public function upgradeTransfer(int $id): View
    {
        /** @var User $user */
        $user = Auth::user();
        $page = $this->getUpgradeTransferPage->execute($user, $id);

        return view('blacksmith::upgrade-transfer', [
            'blacksmith' => $page->blacksmith,
            'user' => $user,
            'sourceItems' => $page->sourceItems,
            'targetItems' => $page->targetItems,
            'transgressors' => $page->transgressors,
            'itemTooltipScript' => $page->itemTooltipScript,
        ]);
    }

    public function upgradeTransferProcess(Request $request, int $id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $data = $request->validate([
            'source_item_id' => ['required', 'integer', 'different:target_item_id'],
            'target_item_id' => ['required', 'integer', 'different:source_item_id'],
            'transgressor_share_item_id' => ['required', 'integer'],
        ]);

        $result = $this->transferUpgrade->execute(new TransferUpgradeDTO(
            user: $user,
            sourceItemId: (int) $data['source_item_id'],
            targetItemId: (int) $data['target_item_id'],
            transgressorShareItemId: (int) $data['transgressor_share_item_id'],
        ));

        session()->flash('message', $result->message);
        session()->flash('upgrade_transfer_success', $result->success);

        return redirect()->route('blacksmith.upgrade_transfer', ['id' => $id]);
    }
}
