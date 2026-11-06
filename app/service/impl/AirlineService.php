<?php

namespace App\service\impl;

use App\repository\interface\IAirlineRepository;
use App\service\interface\IAirlineService;

class AirlineService implements IAirlineService
{
    private IAirlineRepository $airlineRepository;

    public function __construct(
        IAirlineRepository $airlineRepository,
    )
    {
        $this->airlineRepository = $airlineRepository;
    }

    public function getAirlinesByScopes(array $scopes): array
    {
        return in_array('*', $scopes, true)
            ? $this->airlineRepository->getAllAirlines()
            : $this->airlineRepository->findByCallsigns($scopes);
    }
}
