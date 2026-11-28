<?php

declare(strict_types=1);

namespace App\Modules\Post;

use App\Modules\Post\Application\Listeners\NotifyUnreadLettersOnLogin;
use App\Modules\Post\Application\Listeners\SendNewLetterChatMessage;
use App\Modules\Post\Domain\Events\MailboxUnreadStateUpdated;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class PostServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(MailboxUnreadStateUpdated::class, SendNewLetterChatMessage::class);
        Event::listen(Login::class, NotifyUnreadLettersOnLogin::class);

        $this->loadViewsFrom(__DIR__.'/Presentation/Views', 'post');

        Route::middleware(['web', 'auth'])
            ->group(__DIR__.'/Presentation/Http/Route/web.php');

        Route::middleware(['web', 'isAdmin'])
            ->prefix('admin')
            ->name('admin.')
            ->group(__DIR__.'/Presentation/Http/Route/admin.php');
    }
}
