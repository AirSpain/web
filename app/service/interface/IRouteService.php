<?php

namespace App\service\interface;

use App\Models\Route;

interface IRouteService
{
    public function getAllRoutes(): array;

    public function getRouteById(int $routeId): Route;

    public function getRoutesByAirline(int $airlineId): array;

    public function getRoutesByAirlineScopes(array $scopes): array;

    public function getRoutesFromAirlines(array $airlineIds): array;

    public function createRoute(array $data): Route;

    public function editRoute(int $routeId, array $data): Route;

    public function deleteRoute(int $routeId): void;
}
