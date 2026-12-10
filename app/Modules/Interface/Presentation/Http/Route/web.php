<?php

declare(strict_types=1);

use App\Modules\Interface\Presentation\Http\InterfaceController;
use Illuminate\Support\Facades\Route;

Route::get('/on-map', [InterfaceController::class, 'onMap'])->name('on_map');
Route::get('/menu', [InterfaceController::class, 'menu'])->name('menu');
Route::get('/who', [InterfaceController::class, 'who'])->middleware('auth')->name('who');
Route::get('/hero', [InterfaceController::class, 'hero'])->middleware('auth')->name('hero');
Route::get('/game', [InterfaceController::class, 'game'])->name('game');
Route::post('/game/tutorial/character/finish', [InterfaceController::class, 'finishCharacterTutorial'])
    ->middleware(['auth', 'verified', 'throttle:12,1'])
    ->name('game.tutorial.character.finish');
Route::get('/interface', [InterfaceController::class, 'interface'])->middleware('auth')->name('interface');
Route::post('/player/heartbeat', [InterfaceController::class, 'heartbeat'])
    ->middleware(['auth', 'throttle:12,1'])
    ->name('player.heartbeat');

Route::get('/player/csrf-token', [InterfaceController::class, 'csrfToken'])
    ->middleware(['auth', 'throttle:12,1,game-csrf:'])
    ->name('player.csrf-token');
