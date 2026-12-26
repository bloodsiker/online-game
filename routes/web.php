<?php

use App\Modules\HolidayGift\Presentation\HolidayGiftController;
use App\Modules\Location\Presentation\Http\PublicMapController;
use App\Modules\Player\Presentation\Http\Admin\PlayerController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

Route::get('/map', [PublicMapController::class, 'map'])->name('map');
Route::get('/map/{map}/monsters', [PublicMapController::class, 'publicMapMonsters'])->name('map.monsters');
Route::get('/map/{map}/resources', [PublicMapController::class, 'publicMapResources'])->name('map.resources');
Route::get('/map/{slug}', [PublicMapController::class, 'publicMap'])->name('map.public');
Route::get('/map2', [PublicMapController::class, 'map2'])->name('map2');
Route::get('/map3', [PublicMapController::class, 'map3'])->name('map3');
Route::get('/map4', [PublicMapController::class, 'map4'])->name('map4');
Route::get('/map5', [PublicMapController::class, 'map5'])->name('map5');
Route::get('/map6', [PublicMapController::class, 'map6'])->name('map6');
Route::get('/map7', [PublicMapController::class, 'map7'])->name('map7');
Route::get('/map8', [PublicMapController::class, 'map8'])->name('map8');

// // ======== Ручная настройка верификации ======== //
//
// // Показ уведомления о необходимости подтвердить email
// Route::get('/email/verify', function () {
//    return view('auth.verify');
// })->middleware('auth')->name('verification.notice');
//
// // Обработка подтверждения email по ссылке
// Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
//    $request->fulfill();
//    return redirect('/home')->with('success', 'Email успешно подтвержден!');
// })->middleware(['auth', 'signed'])->name('verification.verify');
//
// // Повторная отправка письма с подтверждением
// Route::post('/email/verification-notification', function (Request $request) {
//    $request->user()->sendEmailVerificationNotification();
//    return back()->with('resent', true);
// })->middleware(['auth', 'throttle:6,1'])->name('verification.resend');

// Легаси-адрес прода: старые ссылки и закэшированный JS ведут на artifact_info.php
Route::get('/artifact_info.php', function (): mixed {
    $id = (int) request()->query('artifact_id');
    abort_if($id < 1, 404);

    return redirect()->route('items.info', ['id' => $id]);
});

Route::middleware(['auth', 'prison.context'])->group(function (): void {
    Route::get('/holiday-gifts/{id}', [HolidayGiftController::class, 'point'])->whereNumber('id')->name('holiday_gifts.point');
    Route::post('/holiday-gifts/{id}/{campaign}/claim', [HolidayGiftController::class, 'claim'])->whereNumber(['id', 'campaign'])->name('holiday_gifts.claim');
    Route::post('/items/holiday-gift/{id}/open', [HolidayGiftController::class, 'open'])->whereNumber('id')->name('holiday_gifts.open');
});

Route::post('/admin/impersonation/return', [PlayerController::class, 'returnFromImpersonation'])
    ->middleware('auth')
    ->name('admin.impersonation.return');
