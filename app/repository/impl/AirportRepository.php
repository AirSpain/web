<?php

namespace App\repository\impl;

use App\Models\Airport;
use App\repository\interface\IAirportRepository;

class AirportRepository implements IAirportRepository
{

    public function findByIcao(string $icao): ?Airport
    {
        return Airport::where('icao', $icao)->first();
    }

    public function findHubs(): array
    {
        return Airport::hubs()->get()->all() ?? [];
    }

    public function findAll() : array {
        return Airport::all()->all();
    }
}
