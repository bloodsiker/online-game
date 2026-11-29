<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Item\Application\ItemTooltip\ItemTooltipCollector;
use App\Modules\Item\Application\ItemTooltip\Strategy\ItemModelTooltipStrategy;
use App\Modules\Item\Application\Services\ItemContainerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ItemContainerController extends Controller
{
    public function __construct(private readonly ItemContainerService $containers) {}

    public function show(Request $request, int $id, ItemTooltipCollector $tooltips): View
    {
        $page = $this->containers->contents($request->user(), $id);
        $items = $page['entries']->pluck('item')->merge($page['candidates']->pluck('item'));
        $tooltips->collectFrom(new ItemModelTooltipStrategy($items));

        return view('item::container', $page + [
            'itemTooltipScript' => $tooltips->renderScript(),
            'modal' => $request->boolean('modal'),
        ]);
    }

    public function deposit(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['item_id' => ['required', 'integer', 'min:1'], 'quantity' => ['required', 'integer', 'min:1']]);
        $refreshHotbar = $this->containers->deposit($request->user(), $id, (int) $data['item_id'], (int) $data['quantity']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('item-container.deposited'), 'hotbar_refresh' => $refreshHotbar]);
        }

        return redirect()->route('items.container.show', $id, status: 303)
            ->with('container_status', __('item-container.deposited'))
            ->with('hotbar_refresh', $refreshHotbar);
    }

    public function withdraw(Request $request, int $id, int $itemId): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);
        $this->containers->withdraw($request->user(), $id, $itemId, (int) $data['quantity']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => __('item-container.withdrawn'), 'hotbar_refresh' => false]);
        }

        return redirect()->route('items.container.show', $id, status: 303)
            ->with('container_status', __('item-container.withdrawn'));
    }
}
