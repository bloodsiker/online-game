<?php

use App\Modules\Premium\Presentation\Http\PremiumController;
use App\Modules\Structure\PremiumShop\Presentation\Http\PremiumShopController;
use Illuminate\Support\Facades\Route;

Route::get('/premium/shop', [PremiumShopController::class, 'index'])->name('premium.shop');
Route::post('/premium/buy', [PremiumShopController::class, 'buy'])->name('premium.buy');
Route::post('/premium/add-cart', [PremiumShopController::class, 'addCart'])->name('premium.add_cart');
Route::post('/premium/update-cart', [PremiumShopController::class, 'updateCart'])->name('premium.update_cart');
Route::post('/premium/delete-cart/{id}', [PremiumShopController::class, 'deleteCart'])->name('premium.delete_cart');
Route::post('/premium/clear-cart', [PremiumShopController::class, 'clearCart'])->name('premium.clear_cart');
Route::get('/premium/topup', [PremiumShopController::class, 'topup'])->name('premium.topup');
Route::get('/premium/stock', [PremiumShopController::class, 'stock'])->name('premium.stock');
Route::get('/premium/status', [PremiumController::class, 'index'])->middleware('auth')->name('premium.status');
Route::post('/premium/exchange', [PremiumController::class, 'exchange'])->middleware(['auth', 'throttle:20,1'])->name('premium.exchange');
