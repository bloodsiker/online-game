<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Application\UseCases\GetPutPage;
use App\Modules\Structure\Warehouse\Application\UseCases\GetTakePage;
use App\Modules\Structure\Warehouse\Application\UseCases\PutItems;
use App\Modules\Structure\Warehouse\Application\UseCases\TakeItems;
use App\Modules\Structure\Warehouse\Presentation\Services\WarehousePagePresenter;
use App\Modules\User\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WarehouseController extends Controller
{
    public function __construct(
        private readonly PutItems $putItems,
        private readonly TakeItems $takeItems,
        private readonly GetPutPage $getPutPage,
        private readonly GetTakePage $getTakePage,
        private readonly WarehousePagePresenter $presenter,
    ) {}

    public function index(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $warehouse = Structure::findOrFail($id);
        abort_unless($warehouse->isWarehouse(), 404);
        abort_unless((int) $warehouse->location_id === (int) $user->location_id, 403);

        if ($request->isMethod('POST')) {
            $this->validateItems($request);
            $result = $this->putItems->execute($user, $warehouse, (array) $request->input('item', []));
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __($result->message), 'success' => $result->ok,
                    'storedItems' => $result->items,
                    'page' => $this->presenter->personal($this->getPutPage->execute($user, $warehouse), 'put'),
                ]);
            }
            if (! $result->ok || $result->message !== '') {
                session()->flash('message', $result->message);
            }
            if (! $result->ok) {
                return redirect()->back();
            }
        }

        $dto = $this->getPutPage->execute($user, $warehouse);
        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('warehouse::put', ['page' => $dto]);
        }
        $page = $this->presenter->personal($dto, 'put');

        return $request->expectsJson() ? response()->json($page) : view('warehouse::vue-page', compact('page'));
    }

    public function takeItem(Request $request, int $id): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        $warehouse = Structure::findOrFail($id);
        abort_unless($warehouse->isWarehouse(), 404);
        abort_unless((int) $warehouse->location_id === (int) $user->location_id, 403);

        if ($request->isMethod('POST')) {
            $this->validateItems($request);
            $result = $this->takeItems->execute($user, $warehouse, (array) $request->input('item', []));
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __($result->message), 'success' => $result->ok,
                    'page' => $this->presenter->personal($this->getTakePage->execute($user, $warehouse), 'take'),
                ]);
            }
            if (! $result->ok) {
                session()->flash('message', $result->message);

                return redirect()->back();
            }
        }

        $dto = $this->getTakePage->execute($user, $warehouse);
        if ($request->boolean('plain') && ! $request->expectsJson()) {
            return view('warehouse::take', ['page' => $dto]);
        }
        $page = $this->presenter->personal($dto, 'take');

        return $request->expectsJson() ? response()->json($page) : view('warehouse::vue-page', compact('page'));
    }

    private function validateItems(Request $request): void
    {
        $request->validate([
            'item' => ['sometimes', 'array'], 'item.*' => ['array'],
            'item.*.selected' => ['sometimes', 'boolean'],
            'item.*.count' => ['sometimes', 'integer', 'min:1'],
        ]);
    }
}
