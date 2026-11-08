<?php

namespace App\repository\interface;

use App\Models\Route;

interface IRouteRepository
{
    public function getAllRoutes(): array;

    public function getRouteById(int $routeId): Route;

    public function getRoutesByAirline(int $airlineId): array;

    public function createRoute(Route $route): Route;

    public function updateRoute(Route $route): void;

    public function deleteRoute(int $routeId): void;

    public function findByAirports(string $departureIcao, string $arrivalIcao, int $airlineId): ?Route;
}
