<?php

declare(strict_types=1);

namespace App\Modules\Structure\Warehouse\Presentation\Http\Middleware;

use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseDeliveryService;
use App\Modules\Structure\Warehouse\Application\Services\WarehouseMutex;
use Closure;
use Illuminate\Http\Request;

final class WarehouseMutation
{
    public function __construct(
        private readonly WarehouseMutex $mutex,
        private readonly WarehouseDeliveryService $deliveries,
    ) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();
        $id = (int) $request->route('id');
        if ($request->isMethod('POST')) {
            $structure = Structure::findOrFail($id);
            $clanId = $structure->isClanWarehouse() ? $user->clanMembership?->clan_id : null;

            return $this->mutex->run($user, [$id], $clanId, fn () => $next($request));
        }
        $this->deliveries->completeDue($user, $id);

        return $next($request);
    }
}
