<?php

namespace App\repository\interface;

use App\Models\Aircraft;
use App\Models\AircraftType;

interface IAircraftRepository
{
    public function getAircraftByAirline(int $airlineId): array;

    public function getAircraftByRegistration(string $registration) : Aircraft;

    public function getAircraftById(int $aircraftId) : Aircraft;

    public function saveAircraft(Aircraft $aircraft) : void;


    public function findAircraftOnAirline(int $aircraftId, int $airlineId) : Aircraft;

    public function findAircraftByName(string $aircraftName) : Aircraft;
}
