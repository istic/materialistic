<?php

use App\Http\Controllers\ToggleReasonableController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::post('/preferences/reasonable', ToggleReasonableController::class)->name('preferences.reasonable');
});

Route::view('/account/passkeys', 'account.passkeys')->middleware(['auth', 'verified', 'password.confirm'])->name('account.passkeys');

Route::get('/version', function () {
    return response()->json(config('version'));
})->name('version');
