<?php

use App\Modules\Clan\Presentation\Http\ClanController;
use App\Modules\Clan\Presentation\Http\ClanSkillController;
use App\Modules\Clan\Presentation\Http\ClanTreasuryController;
use App\Modules\Clan\Presentation\Http\ClanWarehouseBuildController;
use App\Modules\Clan\Presentation\Http\ClanWarehouseController;
use App\Modules\Structure\Warehouse\Presentation\Http\Middleware\WarehouseMutation;
use App\Modules\Structure\Warehouse\Presentation\Http\RemoteWarehouseController;
use App\Modules\Structure\Warehouse\Presentation\Http\WarehouseDeliveryController;
use Illuminate\Support\Facades\Route;

Route::get('/clan-info/{clan}', [ClanController::class, 'publicInfo'])->name('clan.public');

Route::middleware('auth')->group(function (): void {
    Route::get('/clan/rating', [ClanController::class, 'rating'])->name('clan.rating');
    Route::post('/clan/apply/{clan}', [ClanController::class, 'apply'])->name('clan.application.apply');
    Route::post('/clan/applications/{application}/accept', [ClanController::class, 'acceptApplication'])->name('clan.application.accept');
    Route::post('/clan/applications/{application}/decline', [ClanController::class, 'declineApplication'])->name('clan.application.decline');
    Route::post('/clan/applications/{application}/withdraw', [ClanController::class, 'withdrawApplication'])->name('clan.application.withdraw');
    Route::get('/clan/member', [ClanController::class, 'member'])->name('clan.member');
    Route::post('/clan/member/save-roles', [ClanController::class, 'saveMemberRoles'])->name('clan.member.save-roles');
    Route::post('/clan/member/leave', [ClanController::class, 'leaveClan'])->name('clan.member.leave');
    Route::delete('/clan/member/{target}', [ClanController::class, 'kickMember'])->name('clan.member.kick');
    Route::get('/clan/role', [ClanController::class, 'role'])->name('clan.role');
    Route::post('/clan/role/add', [ClanController::class, 'addRole'])->name('clan.role.add');
    Route::post('/clan/role/save', [ClanController::class, 'saveRoles'])->name('clan.role.save');
    Route::delete('/clan/role/{role}', [ClanController::class, 'deleteRole'])->name('clan.role.delete');
    Route::post('/clan/invite', [ClanController::class, 'invite'])->name('clan.invite');
    Route::post('/clan/invite/accept/{inviteUuid}', [ClanController::class, 'acceptInvite'])->whereUuid('inviteUuid')->name('clan.invite.accept');
    Route::post('/clan/invite/decline/{inviteUuid}', [ClanController::class, 'declineInvite'])->whereUuid('inviteUuid')->name('clan.invite.decline');
    Route::post('/clan/request/{joinRequest}', [ClanController::class, 'cancelRequest'])->name('clan.request.cancel');
    Route::get('/clan/information', [ClanController::class, 'information'])->name('clan.information');
    Route::get('/clan/characteristics', [ClanController::class, 'characteristics'])->name('clan.characteristics');
    Route::get('/clan/logs', [ClanController::class, 'logs'])->name('clan.logs');
    Route::get('/clan/boss', [ClanController::class, 'boss'])->name('clan.boss');
    Route::get('/clan/storage', [ClanWarehouseController::class, 'contents'])->name('clan.storage');
    Route::get('/clan/quests', [ClanController::class, 'quests'])->name('clan.quests');
    Route::post('/clan/information/description', [ClanController::class, 'saveDescription'])->name('clan.information.save-description');
    Route::post('/clan/information/news', [ClanController::class, 'saveNews'])->name('clan.information.save-news');
    Route::get('/clan', [ClanController::class, 'index'])->name('clan');
    Route::post('/clan', [ClanController::class, 'store'])->name('clan.store');
    Route::get('/clan/skills', [ClanSkillController::class, 'index'])->name('clan.skills');

    Route::post('/clan-warehouse/{id}/deliveries', WarehouseDeliveryController::class)->name('clan.warehouse.delivery');
    Route::get('/clan-warehouse/{id}/other-cities', RemoteWarehouseController::class)->middleware(WarehouseMutation::class)->name('clan.warehouse.remote');
    Route::match(['get', 'post'], '/clan-warehouse/{id}', [ClanWarehouseController::class, 'put'])->middleware(WarehouseMutation::class)->name('clan.warehouse');
    Route::match(['get', 'post'], '/clan-warehouse/{id}/take', [ClanWarehouseController::class, 'take'])->middleware(WarehouseMutation::class)->name('clan.warehouse.take');
    Route::match(['get', 'post'], '/clan-warehouse/{id}/build', ClanWarehouseBuildController::class)->middleware(WarehouseMutation::class)->name('clan.warehouse.build');
    Route::get('/clan-warehouse/{id}/logs', [ClanWarehouseController::class, 'logs'])->middleware(WarehouseMutation::class)->name('clan.warehouse.logs');
    Route::match(['get', 'post'], '/clan-warehouse/{id}/treasury', [ClanTreasuryController::class, 'index'])->name('clan.treasury');

    Route::get('/who/clan', [ClanController::class, 'membersFrame'])->name('who.clan');
});
