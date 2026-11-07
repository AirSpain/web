<?php

namespace App\service\interface;

interface IAirlineService
{
    public function getAirlinesByScopes(array $scopes): array;

    public function getAircrafts(int $airlineId): array;

    public function getUserAirlinesScopes(int $userId): array;
    public function getAircraftsFromAirlines(array $airlineIds) : array;

    public function getAircraftByAirlinesScopes(array $scopes);
}
