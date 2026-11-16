<?php

namespace App\dto;

use App\Models\Airport;

class AirportLocationDTO
{
    public float $latitude;

    public float $longitude;

    public string $icao;

    private function __construct(Airport $airport)
    {
        $this->icao = $airport->icao;
        $this->latitude = $airport->latitude;
        $this->longitude = $airport->longitude;
    }

    public static function build(array $data): AirportLocationDTO
    {
        $airport = new Airport;
        $airport->forceFill($data);

        return new self($airport);
    }

    public static function convertEntityListToDtoList(array $entityList): array
    {
        $result = [];
        foreach ($entityList as $entity) {
            $result[] = new AirportLocationDTO($entity);
        }

        return $result;
    }

    public function convertToEntity(): Airport
    {
        $airport = new Airport;
        $airport->forceFill([
            'icao' => $this->icao,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ]);

        return $airport;
    }
}
