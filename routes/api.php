<?php

use App\Http\Controllers\Api\PreferenceController;
use App\Http\Controllers\Api\ServerController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => 'endpoint');

Route::get('/allservers', [ServerController::class, 'index']);
Route::get('/allservers/free', [ServerController::class, 'free']);
Route::get('/allservers/pro', [ServerController::class, 'pro']);

// The slug "random" picks a free server.
Route::get('/detail/{slug}', [ServerController::class, 'show']);

// /prefrences also exists without the /api prefix, see bootstrap/app.php. The app calls /api/preference.
Route::get('/prefrences', PreferenceController::class);
Route::get('/preference', PreferenceController::class);
