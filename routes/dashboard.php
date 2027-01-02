<?php

use App\Http\Controllers\AircraftController;
use App\Http\Controllers\AirlineController;
use App\Http\Controllers\FlightController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\SimConnect\SimConnectDashboardController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'DashboardMain')->name('index');
Route::inertia('/profile', 'DashboardProfilePage')->name('profile');

Route::get('/admin/aircraft', [AircraftController::class, 'showAircraftEditPage'])
    ->name('administration.aircrafts');

Route::get('/admin/airline', [AirlineController::class, 'showAirlineAdministrationPage'])
    ->name('administration.airlines');

Route::get('/admin/routes', [RouteController::class, 'showRouteAdministrationPage'])
    ->name('administration.routes');

Route::get('/aircrafts/get', [AircraftController::class, 'indexAircrafts'])->name('aircraft.index-aircrafts');
Route::post('/aircrafts/save', [AircraftController::class, 'saveAircraft'])->name('aircraft.save');
Route::post('/aircrafts/delete', [AircraftController::class, 'deleteAircraft'])->name('aircraft.delete');
Route::put('/aircrafts/edit', [AircraftController::class, 'editAircraft'])->name('aircraft.update');

Route::post('/airlines/create', [AirlineController::class, 'createAirline'])->name('airline.create');
Route::put('/airlines/update', [AirlineController::class, 'updateAirline'])->name('airline.update');
Route::post('/airlines/delete', [AirlineController::class, 'deleteAirline'])->name('airline.delete');

Route::post('/routes/create', [RouteController::class, 'createRoute'])->name('route.create');
Route::put('/routes/update', [RouteController::class, 'editRoute'])->name('route.update');
Route::post('/routes/delete', [RouteController::class, 'deleteRoute'])->name('route.delete');

Route::get('/admin/users', [UserController::class, 'userAdministration'])
    ->name('administration.users');
Route::post('/admin/users/permissions', [UserController::class, 'permissionAssignment']);
Route::get('/admin/users/permissions', [UserController::class, 'getPermissions']);

Route::get('/admin/roles', [RoleController::class, 'showRolesAdministrationPage'])->name('administration.roles');
Route::post('/admin/roles', [RoleController::class, 'createRole'])->name('roles.create');
Route::put('/admin/roles/{id}', [RoleController::class, 'editRole'])->name('roles.edit');
Route::delete('/admin/roles/{id}', [RoleController::class, 'deleteRole'])->name('roles.delete');
Route::post('/admin/roles/assign', [UserController::class, 'roleAssignment'])->name('roles.assign');

Route::get('/flight', [FlightController::class, 'index'])->name('flight');
Route::post('/bid', [FlightController::class, 'submitReservation'])->name('bid.submit');
Route::get('/bid/map', [FlightController::class, 'showReservationMap'])->name('bid.map');
Route::post('/jumpseat', [FlightController::class, 'jumpseat'])->name('jumpseat');
Route::get('/destinations', [FlightController::class, 'getDestinations'])->name('destinations');
Route::get('/airport-location', [FlightController::class, 'getAirportLocation'])->name('airport-location');
Route::post('/bid/dispatch', [FlightController::class, 'dispatchBid'])->name('bid.dispatch');
Route::get('/bid/ofp', [FlightController::class, 'showOfp']);
Route::post('/bid/cancel', [FlightController::class, 'cancelBid'])->name('bid.cancel');

// AirSpain ACARS: pairing, the pilot's PCs, Start flight and the flight's status (JSON for the flight page).
Route::prefix('simconnect')->name('simconnect.')->group(function () {
    Route::post('/pairing-code', [SimConnectDashboardController::class, 'pairingCode'])->middleware('throttle:simconnect-codes')->name('pairing-code');
    Route::get('/devices', [SimConnectDashboardController::class, 'devices'])->name('devices');
    Route::delete('/devices/{device}', [SimConnectDashboardController::class, 'revokeDevice'])->whereNumber('device')->name('devices.revoke');
    Route::post('/start-flight', [SimConnectDashboardController::class, 'startFlight'])->name('start-flight');
    Route::get('/trackings/current', [SimConnectDashboardController::class, 'current'])->name('trackings.current');
    Route::get('/trackings/{tracking}', [SimConnectDashboardController::class, 'show'])->name('trackings.show');
    Route::post('/trackings/{tracking}/cancel', [SimConnectDashboardController::class, 'cancel'])->name('trackings.cancel');
    Route::post('/trackings/{tracking}/finish', [SimConnectDashboardController::class, 'finish'])->name('trackings.finish');
});
