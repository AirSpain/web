<?php

namespace App\dto;

use App\Models\Aircraft;

class AircraftDTO
{
    public int $id;

    public int $airlineId;

    public string $name;

    public int $aircraftTypeId;

    public string $registration;

    public function __construct(Aircraft $aircraft)
    {
        $this->id = $aircraft->id;
        $this->airlineId = $aircraft->airline_id;
        $this->aircraftTypeId = $aircraft->aircraft_type_id;
        $this->registration = $aircraft->registration;
        $this->name = $aircraft->name ?? "";
    }

    public static function convertEntityListToDtoList(array $entityList): array
    {
        $response = [];
        foreach ($entityList as $entity) {
            $response[] = new AircraftDTO($entity);
        }

        return $response;
    }

    public function convertToEntity(): Aircraft
    {
        $aircraft = new Aircraft;
        $aircraft->forceFill([
            'id' => $this->id,
            'airline_id' => $this->airlineId,
            'aircraft_type_id' => $this->aircraftTypeId,
            'registration' => $this->registration,
            'name' => $this->name,
        ]);

        return $aircraft;
    }
}
