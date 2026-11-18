<?php

namespace App\service\interface;

use App\dto\RouteDTO;
use App\Models\Route;

interface IRouteService
{
    public function getAllRoutes(): array;

    public function getRouteById(int $routeId): Route;

    public function getRoutesByAirline(int $airlineId): array;

    public function getRoutesByAirlineScopes(array $scopes): array;

    public function getRoutesFromAirlines(array $airlineIds): array;

    public function createRoute(RouteDTO $routeDTO): Route;

    public function editRoute(int $routeId, array $data): Route;

    public function deleteRoute(int $routeId): void;

    public function findRoute(int $airlineId, string $departureIcao, string $arrivalIcao): ?Route;

}
