<?php

namespace App\repository\impl;

use App\Models\Aircraft;
use App\Models\Airline;
use App\repository\interface\IAircraftRepository;

class AircraftRepository implements IAircraftRepository
{
    public function getAircraftByAirline(int $airlineId): array
    {
        $airline = Airline::where('id', $airlineId)->firstOrFail();

        return Aircraft::where('airline_id', $airline->id)->get()->all();

    }

    public function getAircraftByRegistration(string $registration): Aircraft |null
    {
        return Aircraft::where('registration', $registration)->first();
    }

    public function getAircraftById(int $aircraftId): Aircraft
    {
        return Aircraft::where('id', $aircraftId)->first();
    }

    public function saveAircraft(Aircraft $aircraft): void
    {
        $aircraft->saveOrFail();
    }

    public function findAircraftOnAirline(int $aircraftId, int $airlineId): Aircraft
    {
        return Aircraft::where('id', $aircraftId)->andWhere('airline_id', $airlineId)->firstOrFail();
    }

    public function findAircraftByName(string $aircraftName): Aircraft | null
    {
        return Aircraft::where('name', $aircraftName)->first();
    }

    public function removeAircraftById(int $aircraftId): void {
        Aircraft::where('id', $aircraftId)->firstOrFail()->delete();
    }

    public function getAircraftsByType(int $aircraftTypeId): array {
       return  Aircraft::where('aircraft_type_id', $aircraftTypeId)->orderBy('name')->get()->all();
    }
}
