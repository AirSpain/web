<?php

namespace App\dto;

use App\Models\AircraftType;

class AircraftTypeDTO
{
    public int $id;

    public string $name;

    public float $purchasePrice;

    public function __construct(AircraftType $aircraftType)
    {
        $this->id = $aircraftType->id;
        $this->name = $aircraftType->name;
        $this->purchasePrice = $aircraftType->price;
    }

    public static function convertEntityListToDtoList(array $entityList): array
    {
        $response = [];
        foreach ($entityList as $entity) {
            $response[] = new AircraftTypeDTO($entity);
        }

        return $response;
    }

    public function convertToEntity(): AircraftType
    {
        return new AircraftType([
            'id' => $this->id,
            'name' => $this->name,
            'price ' => $this->purchasePrice,
        ]);
    }
}
