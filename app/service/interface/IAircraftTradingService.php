<?php

namespace App\service\interface;

use App\dto\AircraftDTO;
use App\Models\Aircraft;
use App\Models\AircraftType;

interface IAircraftTradingService
{
    public function sellAircraft(int $aircraftId): void;

    public function buyAircraft(int $aircraftTypeId, int $airlineId, string $registration, string $aircraftName ): void;
    public function editAircraft(AircraftDTO $aircraftDTO): void;
}
