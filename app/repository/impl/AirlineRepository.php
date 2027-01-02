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
        $airline->save();
    }

    public function updateAirline(Airline $airline): void
    {
        $airline->save();
    }

    public function deleteAirline(int $airlineId): void
    {
        $this->getAirlineById($airlineId)->delete();
    }

    public function updateAirlineMoney(Airline $airline, float $amount): void
    {
        $airline->updateOrFail(['money' => $amount]);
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

    public function findUserAtachedToAirline(Airline $airline, int $userId): mixed
    {
        return $airline->users()->find($userId);
    }

    public function saveUserAtachementToAirline(Airline $airline, int $userId, ?string $location): void
    {
        $airline->users()->syncWithoutDetaching([
            $userId => ['location' => $location],
        ]);
    }

    public function updateUserLocationInAirline(Airline $airline, int $userId, string $location): void
    {
        $airline->users()->updateExistingPivot($userId, ['location' => $location]);
    }
}
