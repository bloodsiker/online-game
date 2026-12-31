<?php

declare(strict_types=1);

namespace App\Modules\AdminDashboard;

use Illuminate\Support\ServiceProvider;

/** Главная страница админки: сводка по игре. Маршрут — в routes/admin.php (admin.dashboard). */
class AdminDashboardServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/Presentation/Views', 'admin-dashboard');
    }
}
