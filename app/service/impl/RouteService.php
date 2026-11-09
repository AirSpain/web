<?php

namespace App\service\impl;

use App\dto\RouteDTO;
use App\Models\Airline;
use App\Models\Route;
use App\repository\interface\IRouteRepository;
use App\service\interface\IRouteService;
use Illuminate\Support\Facades\DB;

class RouteService implements IRouteService
{
    private IRouteRepository $routeRepository;

    public function __construct(IRouteRepository $routeRepository)
    {
        $this->routeRepository = $routeRepository;
    }

    public function getAllRoutes(): array
    {
        return $this->routeRepository->getAllRoutes();
    }

    public function getRouteById(int $routeId): Route
    {
        return $this->routeRepository->getRouteById($routeId);
    }

    public function getRoutesByAirline(int $airlineId): array
    {
        return $this->routeRepository->getRoutesByAirline($airlineId);
    }

    public function getRoutesByAirlineScopes(array $scopes): array
    {
        $airlineIds = in_array('*', $scopes, true)
            ? Airline::query()->pluck('id')->all()
            : $scopes;

        $routes = [];
        foreach ($airlineIds as $airlineId) {
            $routes = [...$routes, ...$this->getRoutesByAirline((int) $airlineId)];
        }

        return $routes;
    }

    public function getRoutesFromAirlines(array $airlineIds): array
    {
        $routes = [];
        foreach ($airlineIds as $airlineId) {
            $routes = [...$routes, ...$this->getRoutesByAirline((int) $airlineId)];
        }

        return $routes;
    }

    public function createRoute(RouteDTO $routeDTO): Route
    {
        $route = $routeDTO->convertToEntity();

        DB::transaction(function () use ($route) {
            $this->routeRepository->createRoute($route);
        });

        return $route;
    }

    public function editRoute(int $routeId, array $data): Route
    {
        $existingRoute = $this->getRouteById($routeId);
        $dto = RouteDTO::build([
            'airline_id' => $data['airline_id'] ?? $existingRoute->airline_id,
            'departure_icao' => isset($data['departure_icao']) ? strtoupper(trim($data['departure_icao'])) : $existingRoute->departure_icao,
            'arrival_icao' => isset($data['arrival_icao']) ? strtoupper(trim($data['arrival_icao'])) : $existingRoute->arrival_icao,
            'number' => $data['number'] ?? $existingRoute->number,
            'distance' => $data['distance'] ?? $existingRoute->distance,
            'flight_time_minutes' => $data['flight_time_minutes'] ?? $existingRoute->flight_time_minutes,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $existingRoute->is_active,
        ]);

        $route = $dto::convertToEntity();

        DB::transaction(function () use ($route) {
            $this->routeRepository->updateRoute($route);
        });

        return $route;
    }

    public function deleteRoute(int $routeId): void
    {
        DB::transaction(function () use ($routeId) {
            $this->routeRepository->deleteRoute($routeId);
        });
    }
}
