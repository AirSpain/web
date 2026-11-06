<?php

namespace App\repository\impl;

use App\Models\AircraftType;
use App\repository\interface\IAircraftTypeRepository;

class AircraftTypeRepository implements IAircraftTypeRepository
{
    public function findAircraftTypeById(int $aircraftTypeId): AircraftType
    {
        return AircraftType::where('id', $aircraftTypeId)->firstOrFail();
    }

    public function getAllAircraftTypes(): array
    {
        return AircraftType::all()->toArray();
    }
}
