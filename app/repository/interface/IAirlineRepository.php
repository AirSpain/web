<?php

namespace App\repository\interface;

use App\Models\Airline;

interface  IAirlineRepository
{
    public function getAllAirlines(): array;

    public function getAirlineById(int $airlineId): Airline;

    public function saveAirline(Airline $airline): void;

    public function updateAirline(Airline $airline): void;

    public function deleteAirline(int $airlineId): void;

    public function updateAirlineMoney(Airline $airline, float $amount): void;

    public function findByCallsign(string $callsign) : Airline;

    public function findByCallsigns(array $callsigns): array;

    public function findByIds(array $airlineIds): array;

    public function findUserAtachedToAirline(Airline $airline, int $userId) : mixed;
    public function saveUserAtachementToAirline(Airline $airline, int $userId, ?string $location) : void;

    /** Moves an existing pilot of this airline to another airport (jumpseat). */
    public function updateUserLocationInAirline(Airline $airline, int $userId, string $location): void;

}
