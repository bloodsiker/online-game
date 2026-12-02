<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseDeliveryService;
use App\Modules\Structure\Warehouse\Application\UseCases\GetRemoteWarehousePage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class WarehouseDeliveryController extends Controller
{
    public function __invoke(Request $request, int $id, WarehouseDeliveryService $deliveries, GetRemoteWarehousePage $getPage): JsonResponse
    {
        $data = $request->validate([
            'source_id' => ['required', 'integer', 'min:1'], 'request_id' => ['required', 'uuid'],
            'items' => ['required', 'array', 'min:1', 'max:200'], 'items.*' => ['required', 'integer', 'min:1'],
            'speed_level' => ['sometimes', 'integer', 'between:1,5'],
        ]);
        $target = Structure::findOrFail($id);
        abort_unless($request->routeIs('clan.warehouse.delivery') ? $target->isClanWarehouse() : $target->isWarehouse(), 404);
        $selection = [];
        foreach ($data['items'] as $key => $count) {
            abort_unless(ctype_digit((string) $key) && (int) $key > 0 && ! isset($selection[(int) $key]), 422);
            $selection[(int) $key] = (int) $count;
        }
        $deliveries->create($request->user(), $id, (int) $data['source_id'], $selection, $data['request_id'], (int) ($data['speed_level'] ?? 1));
        $page = $getPage->execute($request->user(), $target, (int) $data['source_id']);

        return response()->json([
            'page' => $page, 'success' => true, 'message' => __('Доставка отправлена.'),
            'wallet' => ['money' => $request->user()->money, 'diamond' => $request->user()->diamond],
        ]);
    }
}
