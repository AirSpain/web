<?php

use App\Http\Controllers\AircraftController;
use Illuminate\Support\Facades\Route;
Route::inertia('/', 'DashboardMain')->name("index");
Route::inertia('/profile', 'DashboardProfilePage');
Route::get('/admin/aircraft', [AircraftController::class, 'showAircraftEditPage'])
    ->name('administration.aircrafts');

Route::inertia('/admin/airline', 'DashboardAirlinesAdministration')->name("administration.airlines");

Route::get('/aircrafts/get', [AircraftController::class, 'indexAircrafts'])->name('aircraft.index-aircrafts');

Route::post('/aircrafts/save', [AircraftController::class, 'saveAircraft'])->name("aircraft.save");
Route::post('/aircrafts/delete', [AircraftController::class, 'deleteAircraft'])->name("aircraft.delete");
Route::put('/aircrafts/edit', [AircraftController::class, 'editAircraft'])->name("aircraft.update");
