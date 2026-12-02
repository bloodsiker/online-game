<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Application\UseCases\GetRemoteWarehousePage;
use Illuminate\Http\Request;

final class RemoteWarehouseController extends Controller
{
    public function __invoke(Request $request, int $id, GetRemoteWarehousePage $getPage): mixed
    {
        $data = $request->validate(['warehouse_id' => ['nullable', 'integer', 'min:1']]);
        $source = Structure::findOrFail($id);
        $isClan = $request->routeIs('clan.warehouse.remote');
        abort_unless($isClan ? $source->isClanWarehouse() : $source->isWarehouse(), 404);
        $page = $getPage->execute($request->user(), $source, isset($data['warehouse_id']) ? (int) $data['warehouse_id'] : null);

        return $request->expectsJson() ? response()->json($page) : view('warehouse::vue-page', compact('page'));
    }
}
