<?php

namespace App\dto;

use App\Models\Aircraft;

class AircraftDTO
{
    public string $id;

    public string $airlineId;

    public string $aircraftTypeId;

    public string $registration;

    public function __construct(Aircraft $aircraft)
    {
        $this->id = (string) $aircraft->id;
        $this->airlineId = (string) $aircraft->airline_id;
        $this->aircraftTypeId = (string) $aircraft->aircraft_type_id;
        $this->registration = $aircraft->registration;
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
            'id' => (int) $this->id,
            'airline_id' => (int) $this->airlineId,
            'aircraft_type_id' => (int) $this->aircraftTypeId,
            'registration' => $this->registration,
        ]);

        return $aircraft;
    }
}
