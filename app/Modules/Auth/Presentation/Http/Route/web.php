<?php

declare(strict_types=1);

use App\Modules\Auth\Presentation\Http\ChangePasswordController;
use App\Modules\Auth\Presentation\Http\EmailVerificationController;
use App\Modules\Auth\Presentation\Http\LoginClientInfoController;
use App\Modules\Auth\Presentation\Http\LoginController;
use App\Modules\Auth\Presentation\Http\RegisterController;
use App\Modules\Auth\Presentation\Http\SessionStatusController;
use App\Modules\User\Presentation\Http\Middleware\ApplyGameLocale;
use Illuminate\Support\Facades\Route;

Route::get('/session/status', SessionStatusController::class)
    ->withoutMiddleware(ApplyGameLocale::class)
    ->name('auth.session.status');

Route::post('/session/client-info', LoginClientInfoController::class)
    ->middleware(['auth', 'throttle:6,1'])
    ->withoutMiddleware(ApplyGameLocale::class)
    ->name('auth.session.client-info');

Route::post('/login', [LoginController::class, 'login'])
    ->middleware('throttle:game-login')
    ->name('login');
Route::get('/login/csrf-token', [LoginController::class, 'csrfToken'])
    ->withoutMiddleware(ApplyGameLocale::class)
    ->name('auth.login.csrf-token');
Route::get('/register', [RegisterController::class, 'index'])->name('register');
Route::post('/register', [RegisterController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('register.store');
Route::get('/register/check', [RegisterController::class, 'registerCheck'])->middleware('throttle:30,1')->name('register.check');
Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
    ->middleware('auth')
    ->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
Route::get('/email/verified', [EmailVerificationController::class, 'complete'])
    ->name('verification.complete');
Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.resend');
Route::post('/settings/password', ChangePasswordController::class)
    ->middleware(['auth', 'throttle:5,1'])
    ->name('settings.password.update');
