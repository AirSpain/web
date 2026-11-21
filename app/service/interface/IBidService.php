<?php

namespace App\service\interface;

use App\Models\AircraftType;
use App\Models\Bid;

interface IBidService
{
    public function getBidByUserId(int $userId): Bid;

    public function hasUserBid(int $userId): bool;

    public function createBid(int $userId, string $departureIcao, string $arrivalIcao, int $airlineId, string $route_callsign): void;

    public function getAvailableAircraftTypes(float $distance ) : array;

    public function getAvailableAircrafts(array $aircraftTypes): array;

    public function removeBidByUserId(int $userId) : void;
}
