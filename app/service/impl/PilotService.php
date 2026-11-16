<?php

namespace App\service\impl;

use App\Models\Airport;
use App\Models\User;
use App\repository\interface\IAirlineRepository;
use App\repository\interface\IAirportRepository;
use App\service\interface\IPilotService;

class PilotService implements IPilotService
{
    public function __construct(
        private IAirlineRepository $airlineRepository,
        private IAirportRepository $airportRepository
    ) {}

    public function setPilot(int $userId, int $airlineId): void
    {
        $airline = $this->airlineRepository->getAirlineById($airlineId);
        User::findOrFail($userId);
        $this->airlineRepository->saveUserAtachementToAirline($airline, $userId);
    }

    public function getPilotLocation(int $userId, int $airlineId): Airport | null
    {
        $location =  $this->getPilot($userId, $airlineId)['location'] ?? null;
        return $this->airportRepository->findByIcao($location);
    }

    private function getPilot(int $userId, int $airlineId): array
    {
        $airline = $this->airlineRepository->getAirlineById($airlineId);
        $pilot = $this->airlineRepository->findUserAtachedToAirline($airline, $userId);

        return $pilot === null ? [] : [
            'user_id' => $pilot->id,
            'airline_id' => $airline->id,
            'location' => $pilot->pivot->location,
        ];
    }

    public function setPilotLocation(int $userId, int $airlineId, string $location): void
    {
        // TODO: Implement setPilotLocation() method.
    }
}
