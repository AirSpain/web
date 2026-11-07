<?php

namespace App\service\impl;

use App\repository\interface\IAircraftRepository;
use App\repository\interface\IAirlineRepository;
use App\service\interface\IAirlineService;

class AirlineService implements IAirlineService
{
    private IAirlineRepository $airlineRepository;

    private IAircraftRepository $aircraftRepository;

    public function __construct(
        IAirlineRepository $airlineRepository,
        IAircraftRepository $aircraftRepository,
    ) {
        $this->airlineRepository = $airlineRepository;
        $this->aircraftRepository = $aircraftRepository;
    }

    public function getAirlinesByScopes(array $scopes): array
    {
        return in_array('*', $scopes, true)
            ? $this->airlineRepository->getAllAirlines()
            : $this->airlineRepository->findByCallsigns($scopes);
    }

    public function getAircrafts(int $airlineId): array
    {
        return $this->aircraftRepository->getAircraftByAirline($airlineId);
    }

    public function getAirlineScope(int $airlineId): string
    {
        $airline = $this->airlineRepository->getAirlineById($airlineId);

        return $airline->callsign;
    }

    public function getAirlinesScopes(array $airlines): array
    {
        $response = [];
        foreach ($airlines as $airline) {
            $response[] = $this->getAirlineScope($airline->id);
        }
        return $response;
    }
}
