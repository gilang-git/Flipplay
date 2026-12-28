<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\StudioMediaController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    // Public
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Protected
    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// Public: katalog media FlipPlay
Route::apiResource('media', MediaController::class)->only(['index', 'show']);

// Protected: wajib membawa JWT (role user maupun creator)
Route::middleware('auth:api')->group(function () {
    Route::apiResource('pengguna', PenggunaController::class);

    // Custom action di luar CRUD standar: mengubah relasi koleksi media milik pengguna
    Route::post('/pengguna/{pengguna}/koleksi', [PenggunaController::class, 'addToCollection']);
    Route::delete('/pengguna/{pengguna}/koleksi/{media}', [PenggunaController::class, 'removeFromCollection']);

    // Creator Studio: hanya role creator. auth:api harus dijalankan lebih dulu agar user dikenali.
    Route::middleware('role:creator')->prefix('studio')->name('studio.')->group(function () {
        Route::apiResource('media', StudioMediaController::class);
    });
});
