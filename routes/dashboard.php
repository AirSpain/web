<?php

use App\Http\Controllers\AircraftController;
use App\Http\Controllers\AirlineController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'DashboardMain')->name('index');
Route::inertia('/profile', 'DashboardProfilePage')->name('profile');

Route::get('/admin/aircraft', [AircraftController::class, 'showAircraftEditPage'])
    ->name('administration.aircrafts');

Route::get('/admin/airline', [AirlineController::class, 'showAirlineAdministrationPage'])
    ->name('administration.airlines');

Route::get('/aircrafts/get', [AircraftController::class, 'indexAircrafts'])->name('aircraft.index-aircrafts');
Route::post('/aircrafts/save', [AircraftController::class, 'saveAircraft'])->name('aircraft.save');
Route::post('/aircrafts/delete', [AircraftController::class, 'deleteAircraft'])->name('aircraft.delete');
Route::put('/aircrafts/edit', [AircraftController::class, 'editAircraft'])->name('aircraft.update');

Route::post('/airlines/create', [AirlineController::class, 'createAirline'])->name('airline.create');
Route::put('/airlines/update', [AirlineController::class, 'updateAirline'])->name('airline.update');
Route::post('/airlines/delete', [AirlineController::class, 'deleteAirline'])->name('airline.delete');
