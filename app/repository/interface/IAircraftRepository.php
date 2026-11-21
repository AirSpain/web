<?php

namespace App\repository\interface;

use App\Models\Aircraft;

interface IAircraftRepository
{
    public function getAircraftByAirline(int $airlineId): array;

    public function getAircraftByRegistration(string $registration): ?Aircraft;

    public function getAircraftById(int $aircraftId): ?Aircraft;

    public function saveAircraft(Aircraft $aircraft): void;

    public function findAircraftOnAirline(int $aircraftId, int $airlineId): Aircraft;

    public function findAircraftByName(string $aircraftName): ?Aircraft;

    public function removeAircraftById(int $aircraftId): void;

    public function getAircraftsByType(int $aircraftTypeId): array;
}
