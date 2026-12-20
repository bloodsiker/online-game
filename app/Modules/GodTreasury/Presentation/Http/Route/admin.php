<?php

declare(strict_types=1);

use App\Modules\GodTreasury\Presentation\Http\Admin\GodTreasuryAdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('god-treasury')->name('god_treasury')->group(function (): void {
    Route::get('/', [GodTreasuryAdminController::class, 'index'])->name('');
    Route::post('/settings', [GodTreasuryAdminController::class, 'saveSettings'])->name('.settings');
    Route::get('/map/create', [GodTreasuryAdminController::class, 'createMap'])->name('.map.create');
    Route::post('/map', [GodTreasuryAdminController::class, 'storeMap'])->name('.map.store');
    Route::get('/map/{map}', [GodTreasuryAdminController::class, 'editMap'])->name('.map.edit');
    Route::post('/map/{map}', [GodTreasuryAdminController::class, 'updateMap'])->name('.map.update');
    Route::post('/map/{map}/delete', [GodTreasuryAdminController::class, 'deleteMap'])->name('.map.delete');
});
