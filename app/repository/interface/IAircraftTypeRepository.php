<?php

namespace App\repository\interface;

use App\Models\AircraftType;

interface IAircraftTypeRepository
{
    public function findAircraftTypeById(int $aircraftTypeId): AircraftType;

    public function getAllAircraftTypes(): array;
}
