<?php

namespace App\service\interface;

use App\Models\Airline;

interface IAirlineService
{
    public function getAllAirlines(): array;

    public function getAirlineById(int $airlineId): Airline;

    public function isAirlineCharter(int $airlineId): bool;

    public function getUserLocationInAirline(int $userId, int $airlineId): ?string;

    public function setUserLocationInAirline(int $userId, int $airlineId, string $location): void;

    public function createAirline(array $data): Airline;

    public function updateAirline(int $airlineId, array $data): Airline;

    public function deleteAirline(int $airlineId): void;

    public function getAirlinesByScopes(array $scopes): array;

    public function getAircrafts(int $airlineId): array;

    public function getUserAirlinesScopes(int $userId): array;
    public function getAircraftsFromAirlines(array $airlineIds) : array;

    public function getAircraftByAirlinesScopes(array $scopes);
}
