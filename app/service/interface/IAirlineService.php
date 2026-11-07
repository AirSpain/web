<?php

namespace App\service\interface;

interface IAirlineService
{
    public function getAirlinesByScopes(array $scopes): array;

    public function getAircrafts(int $airlineId): array;

    public function getAirlineScope(int $airlineId): string;

    public function getAirlinesScopes(array $airlines): array;
}
