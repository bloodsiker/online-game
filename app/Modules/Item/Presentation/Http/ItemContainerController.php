<?php

declare(strict_types=1);

namespace App\Modules\Item\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Item\Application\Mappers\ItemContainerPageViewMapper;
use App\Modules\Item\Application\Services\ItemContainerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ItemContainerController extends Controller
{
    public function __construct(
        private readonly ItemContainerService $containers,
        private readonly ItemContainerPageViewMapper $pageMapper,
    ) {}

    public function show(Request $request, int $id): View
    {
        return view('item::container', [
            'state' => $this->pageMapper->map($this->containers->contents($request->user(), $id)),
            'modal' => $request->boolean('modal'),
        ]);
    }

    public function deposit(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['item_id' => ['required', 'integer', 'min:1'], 'quantity' => ['required', 'integer', 'min:1']]);
        $refreshHotbar = $this->containers->deposit($request->user(), $id, (int) $data['item_id'], (int) $data['quantity']);

        if ($request->expectsJson()) {
            return $this->updatedState(request: $request, id: $id, message: __('item-container.deposited'), refreshHotbar: $refreshHotbar);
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
            return $this->updatedState(request: $request, id: $id, message: __('item-container.withdrawn'));
        }

        return redirect()->route('items.container.show', $id, status: 303)
            ->with('container_status', __('item-container.withdrawn'));
    }

    private function updatedState(Request $request, int $id, string $message, bool $refreshHotbar = false): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'message' => $message,
            'hotbar_refresh' => $refreshHotbar,
            'state' => $this->pageMapper->map($this->containers->contents($request->user(), $id)),
        ])->header('Cache-Control', 'private, no-store');
    }
}
