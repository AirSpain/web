<?php

namespace App\repository\impl;

use App\Models\Route;
use App\repository\interface\IRouteRepository;

class RouteRepository implements IRouteRepository
{
    public function getAllRoutes(): array
    {
        return Route::all()->all();
    }

    public function getRouteById(int $routeId): Route
    {
        return Route::where('id', $routeId)->firstOrFail();
    }

    public function getRoutesByAirline(int $airlineId): array
    {
        return Route::where('airline_id', $airlineId)->get()->all();
    }

    public function createRoute(Route $route): Route
    {
        $route->save();

        return $route;
    }

    public function updateRoute(Route $route): void
    {
        $existingRoute = Route::findOrFail($route->id);
        $existingRoute->fill($route->getAttributes())->save();
    }

    public function deleteRoute(int $routeId): void
    {
        $this->getRouteById($routeId)->delete();
    }

    public function findByAirports(string $departureIcao, string $arrivalIcao, int $airlineId): ?Route
    {
        return Route::where('airline_id', $airlineId)
            ->where('departure_icao', strtoupper($departureIcao))
            ->where('arrival_icao', strtoupper($arrivalIcao))
            ->first();
    }
}
