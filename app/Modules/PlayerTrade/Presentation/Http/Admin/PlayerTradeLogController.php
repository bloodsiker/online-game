<?php

declare(strict_types=1);

namespace App\Modules\PlayerTrade\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\PlayerTrade\Application\DTOs\PlayerTradeLogFilters;
use App\Modules\PlayerTrade\Application\UseCases\GetPlayerTradeLogs;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PlayerTradeLogController extends Controller
{
    public function index(Request $request, GetPlayerTradeLogs $getLogs): View
    {
        $filters = PlayerTradeLogFilters::fromRequest(request: $request);
        $trades = $getLogs->execute(filters: $filters);

        return view('player-trade::admin.logs', [
            'trades' => $trades,
            'sides' => $getLogs->sides(trades: $trades),
            'filters' => $filters,
            'statuses' => PlayerTradeLogFilters::STATUSES,
        ]);
    }
}
