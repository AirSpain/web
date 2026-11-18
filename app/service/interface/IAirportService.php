<?php

namespace App\service\interface;

use App\Models\Airport;

interface IAirportService
{
    public function getByIcao(string $icao): Airport;

    public function getHubs(): array;
}
