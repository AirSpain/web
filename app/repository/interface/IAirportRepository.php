<?php

namespace App\repository\interface;

use App\Models\Airport;

interface IAirportRepository
{
    public function findByIcao(string $icao): ?Airport;
    public function findHubs() : array;

    public function findAll() : array;
}
