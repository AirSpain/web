<?php

namespace App\repository\impl;

use App\Models\Airline;
use App\repository\interface\IAirlineRepository;

class AirlineRepository implements IAirlineRepository
{
    public function getAllAirlines(): array
    {
        return Airline::all()->all();
    }

    public function getAirlineById(int $airlineId): Airline
    {
        return Airline::where('id', $airlineId)->firstOrFail();
    }

    public function saveAirline(Airline $airline): void
    {
        $airline->saveOrIgnore();
    }

    public function updateAirlineMoney(Airline $airline, float $amount): void
    {
        $airline->updateOrFail(['amount' => $amount]);
    }

    public function findByCallsign(string $callsign): Airline
    {
        return Airline::where('callsign', $callsign)->firstOrFail();
    }

    public function findByCallsigns(array $callsigns): array
    {
        return Airline::whereIn('callsign', $callsigns)->get()->all()->all();
    }

    public function findByIds(array $airlineIds): array
    {
        return Airline::whereIn('id', $airlineIds)->get()->all();
    }
}
