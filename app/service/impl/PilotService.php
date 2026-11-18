<?php

namespace App\service\impl;

use App\Models\Airport;
use App\Models\Pilot;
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

    public function setPilot(int $userId, int $airlineId, ?string $location = null): void
    {
        $airline = $this->airlineRepository->getAirlineById($airlineId);
        $user = User::findOrFail($userId);
        if (! $this->userHasPilot($user->id, $airline->id)) {
            $airportIcao =  $location ?? $user->nearest_icao;
            $this->airlineRepository->saveUserAtachementToAirline($airline, $user->id, $airportIcao);
        }

    }

    public function userHasPilot(int $userId, int $airlineId): bool
    {
        $airline = $this->airlineRepository->getAirlineById($airlineId);
        $user = User::findOrFail($userId);

        return $this->airlineRepository->findUserAtachedToAirline($airline, $user->id) !== null;
    }

    public function getPilotLocation(int $userId, int $airlineId): ?Airport
    {
        $icao = Pilot::where('user_id', $userId)
            ->where('airline_id', $airlineId)
            ->value('location');

        return $this->airportRepository->findByIcao($icao);
    }

    private function getPilot(int $userId, int $airlineId): Pilot
    {
        $airline = $this->airlineRepository->getAirlineById($airlineId);
        $pilot = $this->airlineRepository->findUserAtachedToAirline($airline, $userId);

        return new Pilot($pilot->toArray() ?? []);
    }
}
