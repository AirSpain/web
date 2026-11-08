<?php

namespace App\service\impl;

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

    public function createRoute(array $data): Route
    {
        $route = new Route();
        $route->forceFill([
            'airline_id' => $data['airline_id'],
            'departure_icao' => strtoupper(trim($data['departure_icao'])),
            'arrival_icao' => strtoupper(trim($data['arrival_icao'])),
            'name' => $data['name'] ?? sprintf('%s-%s', strtoupper(trim($data['departure_icao'])), strtoupper(trim($data['arrival_icao']))),
            'distance_km' => $data['distance_km'] ?? 0,
            'flight_time_minutes' => $data['flight_time_minutes'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);

        DB::transaction(function () use ($route) {
            $this->routeRepository->createRoute($route);
        });

        return $route;
    }

    public function editRoute(int $routeId, array $data): Route
    {
        $route = $this->getRouteById($routeId);

        $route->forceFill([
            'airline_id' => $data['airline_id'] ?? $route->airline_id,
            'departure_icao' => isset($data['departure_icao']) ? strtoupper(trim($data['departure_icao'])) : $route->departure_icao,
            'arrival_icao' => isset($data['arrival_icao']) ? strtoupper(trim($data['arrival_icao'])) : $route->arrival_icao,
            'name' => $data['name'] ?? $route->name,
            'distance_km' => $data['distance_km'] ?? $route->distance_km,
            'flight_time_minutes' => $data['flight_time_minutes'] ?? $route->flight_time_minutes,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $route->is_active,
        ]);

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
