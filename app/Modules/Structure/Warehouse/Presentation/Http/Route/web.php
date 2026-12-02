<?php

use App\Modules\Structure\Warehouse\Presentation\Http\Middleware\WarehouseMutation;
use App\Modules\Structure\Warehouse\Presentation\Http\RemoteWarehouseController;
use App\Modules\Structure\Warehouse\Presentation\Http\WarehouseController;
use App\Modules\Structure\Warehouse\Presentation\Http\WarehouseDeliveryController;
use Illuminate\Support\Facades\Route;

Route::post('/warehouse/{id}/deliveries', WarehouseDeliveryController::class)->name('warehouse.delivery');
Route::match(['GET', 'POST'], '/warehouse/{id}/take-item', [WarehouseController::class, 'takeItem'])->middleware(WarehouseMutation::class)->name('warehouse.take_item');
Route::get('/warehouse/{id}/other-cities', RemoteWarehouseController::class)->middleware(WarehouseMutation::class)->name('warehouse.remote');
Route::match(['GET', 'POST'], '/warehouse/{id}', [WarehouseController::class, 'index'])->middleware(WarehouseMutation::class)->name('warehouse');
