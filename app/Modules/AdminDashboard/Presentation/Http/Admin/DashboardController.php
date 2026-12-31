<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard\Presentation\Http\Admin;

use App\Http\Controllers\Controller;
use App\Modules\AdminDashboard\Application\UseCases\GetAdminDashboard;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(Request $request, GetAdminDashboard $dashboard): View
    {
        return view('admin-dashboard::index', $dashboard->execute(fresh: $request->boolean('fresh'))->toViewData());
    }
}
