<?php

use App\Modules\Item\Presentation\Http\ItemContainerController;
use App\Modules\Item\Presentation\Http\ItemController;
use App\Modules\Item\Presentation\Http\LockpickingController;
use App\Modules\Item\Presentation\Http\QuiverController;
use App\Modules\ItemAssembly\Presentation\Http\ComboCubeController;
use Illuminate\Support\Facades\Route;

Route::get('/item/info/{id}', [ItemController::class, 'info'])->name('items.info');
Route::get('/item/info/s/{id}', [ItemController::class, 'infoByShareItem'])->name('items.info.share');

Route::middleware(['auth', 'prison.context'])->group(function (): void {
    Route::post('/items/use/{id}', [ItemController::class, 'useItem'])->name('items.use');
    Route::post('/items/put-on/{id}', [ItemController::class, 'putOn'])->name('items.put_on');
    Route::post('/items/put-off/{id}', [ItemController::class, 'putOff'])->name('items.put_off');
    Route::post('/items/pickup/{id}', [ItemController::class, 'pickUp'])->name('items.pick_up');
    Route::post('/items/open-chest/{id}', [ItemController::class, 'openChest'])->name('items.open_chest');
    Route::get('/items/view-chest/{id}', [ItemController::class, 'viewChest'])->name('items.view_chest');
    Route::post('/items/pickup-chest/{chest}/{id}', [ItemController::class, 'pickUpInChest'])->name('items.pickup_chest');
    Route::get('/items/hand-over/{id}', [ItemController::class, 'handOver'])->name('items.hand_over');
    Route::post('/items/hand-over-to-user/{id}', [ItemController::class, 'handOverToUser'])->name('items.hand_over_to_user');
    Route::post('/items/drop/{id}', [ItemController::class, 'dropItem'])->name('items.drop');
    Route::get('/items/container/{id}', [ItemContainerController::class, 'show'])->whereNumber('id')->name('items.container.show');
    Route::post('/items/container/{id}/deposit', [ItemContainerController::class, 'deposit'])
        ->whereNumber('id')->middleware('throttle:60,1')->name('items.container.deposit');
    Route::post('/items/container/{id}/withdraw/{itemId}', [ItemContainerController::class, 'withdraw'])
        ->whereNumber(['id', 'itemId'])->middleware('throttle:60,1')->name('items.container.withdraw');
    Route::post('/items/fill-quiver/{id}', [QuiverController::class, 'fill'])->name('items.fill_quiver');
    Route::get('/items/combo-cube/{id}', [ComboCubeController::class, 'show'])
        ->whereNumber('id')->name('items.combo-cube.show');
    Route::post('/items/combo-cube/{id}/transform', [ComboCubeController::class, 'transform'])
        ->whereNumber('id')->middleware('throttle:30,1')->name('items.combo-cube.transform');
    Route::get('/items/lockpick/{id}', [LockpickingController::class, 'show'])->name('items.lockpick.show');
    Route::post('/items/lockpick/{id}/start', [LockpickingController::class, 'start'])->name('items.lockpick.start');
    Route::post('/items/lockpick/{id}/complete', [LockpickingController::class, 'complete'])->name('items.lockpick.complete');
    Route::post('/items/lockpick/{id}/cancel', [LockpickingController::class, 'cancel'])->name('items.lockpick.cancel');
});
