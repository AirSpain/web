<?php

namespace App\dto;

use App\Models\Aircraft;

class AircraftDTO
{
    public string $id;

    public string  $airlineId;

    public string $name;

    public int $aircraftTypeId;

    public string $registration;

    private function __construct(Aircraft $aircraft)
    {
        $this->id = $aircraft->id;
        $this->airlineId = $aircraft->airline_id;
        $this->aircraftTypeId = $aircraft->aircraft_type_id;
        $this->registration = $aircraft->registration;
        $this->name = $aircraft->name ?? '';
    }

    public static function build(array $data): AircraftDTO
    {
        $aircraft = new Aircraft;
        $aircraft->forceFill([
            'id' => $data['id'],
            'airline_id' => $data['airlineId'],
            'aircraft_type_id' => $data['aircraftTypeId'],
            'registration' => $data['registration'],
            'name' => $data['name'] ?? '',
        ]);

        return new self($aircraft);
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
