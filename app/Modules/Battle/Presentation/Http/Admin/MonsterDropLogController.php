<?php

declare(strict_types=1);

namespace App\Modules\Battle\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Battle\Application\DTOs\MonsterDropLogFilters;
use App\Modules\Battle\Application\UseCases\GetMonsterDropLogs;
use App\Modules\Battle\Domain\Enums\MonsterDropDelivery;
use App\Modules\Share\Domain\Enums\ItemRarity;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class MonsterDropLogController extends Controller
{
    public function index(Request $request, GetMonsterDropLogs $getLogs): View
    {
        $filters = MonsterDropLogFilters::fromRequest(request: $request);

        $logs = $getLogs->execute(filters: $filters);

        return view('battle::admin.drop-logs', [
            'logs' => $logs,
            'fates' => $getLogs->groundFates(logs: $logs),
            'summary' => $getLogs->summary(filters: $filters),
            'filters' => $filters,
            'rarities' => ItemRarity::cases(),
            'deliveries' => MonsterDropDelivery::cases(),
            'periods' => MonsterDropLogFilters::PERIODS,
        ]);
    }
}
