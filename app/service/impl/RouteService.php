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
            'id' => $existingRoute->id,
            'airlineId' => $data['airlineId'] ?? $existingRoute->airline_id,
            'departure' => isset($data['departure']) ? strtoupper(trim($data['departure'])) : $existingRoute->departure_icao,
            'arrival' => isset($data['arrival']) ? strtoupper(trim($data['arrival'])) : $existingRoute->arrival_icao,
            'number' => $data['number'] ?? $existingRoute->number,
            'distance' => $data['distance'] ?? $existingRoute->distance,
            'flightMinutes' => $data['flightMinutes'] ?? $existingRoute->flight_time_minutes,
            'isActive' => array_key_exists('isActive', $data) ? (bool) $data['isActive'] : $existingRoute->is_active,
        ]);

        $route = $dto->convertToEntity();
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

    public function findRoute(int $airlineId, string $departureIcao, string $arrivalIcao): ?Route
    {
        $routes = $this->getRoutesByAirline($airlineId);
        return array_find($routes, function (Route $route) use ($departureIcao, $arrivalIcao) {
            return $route->departure_icao === $departureIcao && $route->arrival_icao === $arrivalIcao;
        });
    }
}
