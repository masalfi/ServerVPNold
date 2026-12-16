<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\CacheController;
use App\Http\Controllers\Admin\CredentialController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PreferenceController;
use App\Http\Controllers\Admin\ServerController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => 'endpoint');

Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [LoginController::class, 'show'])->name('login');
        Route::post('/login', [LoginController::class, 'store']);
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

        Route::redirect('/', '/admin/servers')->name('admin');
        Route::redirect('/dashboard', '/admin/servers');

        // Before the resource, which would read "credentials" as a server id.
        Route::get('/servers/credentials', [CredentialController::class, 'edit'])->name('servers.credentials.edit');
        Route::put('/servers/credentials', [CredentialController::class, 'update'])->name('servers.credentials.update');
        Route::resource('servers', ServerController::class)->except('show');
        Route::patch('/servers/{server}/status', [ServerController::class, 'status'])->name('servers.status');

        Route::get('/preferences', [PreferenceController::class, 'edit'])->name('preferences.edit');
        Route::put('/preferences', [PreferenceController::class, 'update'])->name('preferences.update');

        Route::post('/cache/clear', CacheController::class)->name('cache.clear');

        Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    });
});
