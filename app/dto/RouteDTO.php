<?php

namespace App\dto;

use App\Models\Route;

class RouteDTO
{
    public ?string $id = null;

    public string $airlineId;

    public string $departure;

    public string $arrival;

    public string $number;

    public int $distance;

    public int $flightMinutes;

    public bool $isActive;

    private function __construct(Route $route)
    {
        $this->id = $route->id;
        $this->airlineId = $route->airline_id;
        $this->number = $route->number;
        $this->distance = $route->distance;
        $this->flightMinutes = $route->flight_time_minutes ;
        $this->isActive = $route->is_active;
        $this->departure = $route->departure_icao;
        $this->arrival = $route->arrival_icao;
    }

    public static function build(array $data): RouteDTO
    {
        $route = new Route;
        $attributes = [
            'airline_id' => $data['airlineId'],
            'number' => $data['number'] ?? 0,
            'distance' => $data['distance'] ?? 0,
            'flight_time_minutes' => $data['flightMinutes'] ?? 0,
            'is_active' => $data['isActive'],
            'departure_icao' => $data['departure'] ?? '',
            'arrival_icao' => $data['arrival'] ?? '',
        ];
        if (array_key_exists('id', $data) && $data['id'] !== null) {
            $attributes['id'] = $data['id'];
        }
        $route->forceFill($attributes);

        return new self($route);
    }

    public static function convertEntityListToDTOList(array $entityList): array
    {
        $response = [];
        foreach ($entityList as $entity) {
            $response[] = new RouteDTO($entity);
        }

        return $response;
    }

    public function convertToEntity()
    {
        $route = new Route;
        $attributes = [
            'airline_id' => $this->airlineId,
            'number' => $this->number,
            'distance' => $this->distance,
            'flight_time_minutes' => $this->flightMinutes,
            'is_active' => $this->isActive,
            'departure_icao' => $this->departure,
            'arrival_icao' => $this->arrival,
        ];
        if ($this->id !== null) {
            $attributes['id'] = $this->id;
        }
        $route->forceFill($attributes);

        return $route;
    }
}
