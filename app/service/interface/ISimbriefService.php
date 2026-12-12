<?php

namespace App\service\interface;

use App\Models\AircraftType;

interface  ISimbriefService
{
    public function sign(AircraftType $aircraftTypeType, string $aircraftRegistration, string $callsign,  string $orig, string $dest): array;
    public function fetchOfp(string $ofpId): ?array;
}
