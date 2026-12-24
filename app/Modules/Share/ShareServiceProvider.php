<?php

declare(strict_types=1);

namespace App\Modules\Share;

use App\Modules\Share\Infrastructure\Persistence\SchemaTables;
use Illuminate\Support\ServiceProvider;

class ShareServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Один на запрос: держит уже проверенные таблицы в памяти.
        $this->app->singleton(SchemaTables::class);
    }
}
