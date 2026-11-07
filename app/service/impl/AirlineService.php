<?php

namespace App\service\impl;

use App\Models\User;
use App\Models\Airline;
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
            : $this->airlineRepository->findByIds($scopes);
    }

    public function getAircrafts(int $airlineId): array
    {
        return $this->aircraftRepository->getAircraftByAirline($airlineId);
    }

    public function getAircraftsFromAirlines(array $airlineIds): array
    {
        $result = [];
        foreach ($airlineIds as $airlineId) {
        array_push($result, ...$this->getAircrafts($airlineId));
    }

    return $result;
    }

    public function getAircraftByAirlinesScopes(array $scopes)
    {
        $airlines = $this->getAirlinesByScopes($scopes);
        $airlineIds = array_map(fn (Airline $airline) => $airline->id, $airlines);
        return $this->getAircraftsFromAirlines($airlineIds);
    }

    public function getUserAirlinesScopes(int $userId): array
    {
        $response = [];
        $airlines = User::where('id', $userId)->first()->airlines->all() ?? [];
        foreach ($airlines as $airline) {
            $response[] = $airline->id;
        }

        return $response;
    }
}
