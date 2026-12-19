<?php

declare(strict_types=1);

use App\Modules\User\Presentation\Http\GameSettingsController;
use App\Modules\User\Presentation\Http\UserController;
use App\Modules\User\Presentation\Http\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::post('/logout', [UserController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/settings', [GameSettingsController::class, 'show'])->middleware('auth')->name('settings');
Route::post('/settings', [GameSettingsController::class, 'update'])->middleware(['auth', 'throttle:30,1'])->name('settings.update');
Route::post('/settings/map-players', [GameSettingsController::class, 'updateMapPlayers'])->middleware(['auth', 'throttle:60,1'])->name('settings.map-players');
Route::get('/info/u/{id}', [UserController::class, 'info'])->name('info.user');
Route::get('/info/u/{id}/effects', [UserController::class, 'effects'])->whereNumber('id')->name('info.user.effects');
Route::get('/settings/profile', [UserProfileController::class, 'show'])->middleware('auth')->name('settings.profile');
Route::post('/settings/profile', [UserProfileController::class, 'update'])->middleware(['auth', 'throttle:10,1'])->name('settings.profile.update');
Route::post('/settings/profile/preview', [UserProfileController::class, 'preview'])->middleware(['auth', 'throttle:60,1'])->name('settings.profile.preview');
Route::get('/settings/profile/items', [UserProfileController::class, 'items'])->middleware(['auth', 'throttle:30,1'])->name('settings.profile.items');
