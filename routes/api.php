<?php

use App\Http\Controllers\InstallationController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'getAccessToken'])->middleware('throttle:login');

Route::middleware(['verified','auth:sanctum'])->group(function () {
    Route::post('/installations', [InstallationController::class, 'store'])
        ->middleware('throttle:10,1');

    // Resto: token de usuario + firma de la instalación
    Route::middleware('installation.signed')->group(function () {
        Route::get('/user', fn (Request $request) => $request->user());
        Route::get('/installations', [InstallationController::class, 'index']);
        Route::delete('/installations/{installation}', [InstallationController::class, 'destroy']);
    });
});
