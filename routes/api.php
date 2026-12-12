<?php

use App\Http\Controllers\FlightController;
use App\Http\Controllers\InstallationController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'getAccessToken'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn(Request $r) => $r->user());
    Route::get('/ofp', [FlightController::class, 'showOfp']);
});
