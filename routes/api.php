<?php

use App\Http\Controllers\FlightController;
use App\Http\Controllers\SimConnect\SimConnectApiController;
use App\Http\Controllers\InstallationController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'getAccessToken'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn(Request $r) => $r->user());
    Route::get('/ofp', [FlightController::class, 'showOfp']);
});

/*
| AirSpainSimConnect (the simulator listener). Contract: docs/api.md of the listener repository.
| Only /pair works without a token; the rest needs the PC's own token, never a pilot's.
*/
Route::middleware('simconnect.version')->group(function () {
    Route::post('/pair', [SimConnectApiController::class, 'pair'])->middleware('throttle:simconnect-pair');

    Route::middleware(['auth:sanctum', 'simconnect.device', 'throttle:simconnect-device'])->group(function () {
        Route::post('/sync', [SimConnectApiController::class, 'sync']);
        Route::post('/broadcasting/auth', [SimConnectApiController::class, 'broadcastingAuth']);
        Route::post('/trackings/{tracking}/accept', [SimConnectApiController::class, 'accept']);
        Route::post('/trackings/{tracking}/telemetry', [SimConnectApiController::class, 'telemetry']);
        Route::post('/trackings/{tracking}/report', [SimConnectApiController::class, 'report']);
        Route::delete('/device', [SimConnectApiController::class, 'unpair']);
    });
});
