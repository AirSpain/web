<?php

namespace App\service\interface;

interface IAirlineService
{
    public function getAirlinesByScopes(array $scopes): array;
}
