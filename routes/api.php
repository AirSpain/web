<?php

use App\Http\Controllers\InstallationController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'getAccessToken'])->middleware('throttle:login');

Route::get('/user', fn (Request $request) => $request->user());
