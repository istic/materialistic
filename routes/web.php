<?php

use App\Http\Controllers\Admin\GrantAdminController;
use App\Http\Controllers\Admin\ListUsersController;
use App\Http\Controllers\Admin\RevokeAdminController;
use App\Http\Controllers\CreateCampaignController;
use App\Http\Controllers\CreatePledgeController;
use App\Http\Controllers\DestroyPledgeController;
use App\Http\Controllers\EditCampaignController;
use App\Http\Controllers\EditPledgeController;
use App\Http\Controllers\EditPledgeDeliveryController;
use App\Http\Controllers\ListPledgesController;
use App\Http\Controllers\RedirectInFlightController;
use App\Http\Controllers\ShowCategoryBreakdownController;
use App\Http\Controllers\ShowDocPageController;
use App\Http\Controllers\ShowHomeController;
use App\Http\Controllers\ShowLatenessController;
use App\Http\Controllers\ShowMonthlyBreakdownController;
use App\Http\Controllers\ShowProfileController;
use App\Http\Controllers\ShowStatsController;
use App\Http\Controllers\ShowVersionController;
use App\Http\Controllers\StoreCampaignController;
use App\Http\Controllers\StorePledgeController;
use App\Http\Controllers\ToggleReasonableController;
use App\Http\Controllers\UpdateCampaignController;
use App\Http\Controllers\UpdatePasswordController;
use App\Http\Controllers\UpdatePledgeController;
use App\Http\Controllers\UpdatePledgeDeliveryController;
use App\Http\Controllers\UpdateProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', ShowHomeController::class)->name('home');
Route::get('/docs/{page}', ShowDocPageController::class)->where('page', 'about|colophon|cookies|terms')->name('docs.show');
Route::get('/version', ShowVersionController::class)->name('version');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', ShowStatsController::class)->name('dashboard');
    Route::get('/my/stats', ShowStatsController::class)->name('stats');
    Route::get('/my/by-category', ShowCategoryBreakdownController::class)->name('breakdown.category');
    Route::get('/my/by-month', ShowMonthlyBreakdownController::class)->name('breakdown.month');
    Route::get('/my/by-lateness/{status?}', ShowLatenessController::class)->where('status', 'delivered|waiting')->name('breakdown.lateness');
    Route::get('/my/in-flight', RedirectInFlightController::class)->name('in-flight');
    Route::post('/preferences/reasonable', ToggleReasonableController::class)->name('preferences.reasonable');
    Route::get('/campaigns/create', CreateCampaignController::class)->name('campaigns.create');
    Route::post('/campaigns', StoreCampaignController::class)->name('campaigns.store');
    Route::get('/campaigns/{campaign}/edit', EditCampaignController::class)->name('campaigns.edit');
    Route::put('/campaigns/{campaign}', UpdateCampaignController::class)->name('campaigns.update');
    Route::get('/pledges/create', CreatePledgeController::class)->name('pledges.create');
    Route::post('/pledges', StorePledgeController::class)->name('pledges.store');
    Route::get('/pledges/{pledge}/edit', EditPledgeController::class)->name('pledges.edit');
    Route::put('/pledges/{pledge}', UpdatePledgeController::class)->name('pledges.update');
    Route::delete('/pledges/{pledge}', DestroyPledgeController::class)->name('pledges.destroy');
    Route::get('/pledges/{pledge}/delivery', EditPledgeDeliveryController::class)->name('pledges.delivery.edit');
    Route::patch('/pledges/{pledge}/delivery', UpdatePledgeDeliveryController::class)->name('pledges.delivery');
    Route::get('/my/projects', ListPledgesController::class)->name('pledges.index');
    Route::get('/profile', ShowProfileController::class)->name('profile');
    Route::put('/profile', UpdateProfileController::class)->name('profile.update');
    Route::put('/profile/password', UpdatePasswordController::class)->name('profile.password');
});

Route::redirect('/account/settings', '/profile', 301);

Route::middleware(['auth', 'verified', 'can:admin.access'])->prefix('admin')->group(function () {
    Route::get('/users', ListUsersController::class)->name('admin.users.index');
    Route::post('/users/{user}/admin', GrantAdminController::class)->name('admin.users.grant');
    Route::delete('/users/{user}/admin', RevokeAdminController::class)->name('admin.users.revoke');
});

Route::view('/account/passkeys', 'account.passkeys')->middleware(['auth', 'verified', 'password.confirm'])->name('account.passkeys');
