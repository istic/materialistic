<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/dashboard', 'dashboard')->middleware(['auth', 'verified'])->name('dashboard');
Route::view('/account/passkeys', 'account.passkeys')->middleware(['auth', 'verified', 'password.confirm'])->name('account.passkeys');

Route::get('/version', function () {
    return response()->json(config('version'));
})->name('version');
