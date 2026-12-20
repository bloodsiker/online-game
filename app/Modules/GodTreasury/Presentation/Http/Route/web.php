<?php

declare(strict_types=1);

use App\Modules\GodTreasury\Presentation\Http\GodTreasuryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'prison.context'])->prefix('/god-treasury')->group(function (): void {
    Route::get('/panel', [GodTreasuryController::class, 'state'])->middleware('throttle:120,1,god-treasury-state')->name('god-treasury.state');
    Route::post('/mechanism', [GodTreasuryController::class, 'mechanism'])->middleware('throttle:30,1,god-treasury-mechanism')->name('god-treasury.mechanism');
    Route::post('/hall', [GodTreasuryController::class, 'hall'])->middleware('throttle:30,1,god-treasury-hall')->name('god-treasury.hall');
});
