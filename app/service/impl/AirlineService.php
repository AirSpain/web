<?php

namespace App\service\impl;

use App\Exceptions\AirlineNameAlreadyExistsException;
use App\Exceptions\CallsignAlreadyExistsException;
use App\Models\Airline;
use App\Models\User;
use App\repository\interface\IAircraftRepository;
use App\repository\interface\IAirlineRepository;
use App\service\interface\IAirlineService;
use Illuminate\Support\Facades\DB;

class AirlineService implements IAirlineService
{
    private IAirlineRepository $airlineRepository;

    private IAircraftRepository $aircraftRepository;

    public function __construct(
        IAirlineRepository $airlineRepository,
        IAircraftRepository $aircraftRepository,
    ) {
        $this->airlineRepository = $airlineRepository;
        $this->aircraftRepository = $aircraftRepository;
    }

    public function getAllAirlines(): array
    {
        return $this->airlineRepository->getAllAirlines();
    }

    public function getAirlineById(int $airlineId): Airline
    {
        return $this->airlineRepository->getAirlineById($airlineId);
    }

    public function isAirlineCharter(int $airlineId): bool
    {
        return $this->getAirlineById($airlineId)->is_charter === true;
    }

    public function getUserLocationInAirline(int $userId, int $airlineId): ?string
    {
        $user = User::where('id', $userId)->firstOrFail();

        $membership = $user->airlines()
            ->where('airline_id', $airlineId)
            ->first();

        return $membership?->pivot?->location ?: null;
    }

    public function setUserLocationInAirline(int $userId, int $airlineId, string $location): void
    {
        $user = User::where('id', $userId)->firstOrFail();

        $user->airlines()->syncWithoutDetaching([
            $airlineId => ['location' => strtoupper(trim($location))],
        ]);
    }

    public function createAirline(array $data): Airline
    {
        $callsign = strtoupper(trim((string) ($data['callsign'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));

        if ($callsign !== '' && Airline::where('callsign', $callsign)->exists()) {
            throw new CallsignAlreadyExistsException($callsign);
        }

        if ($name !== '' && Airline::where('name', $name)->exists()) {
            throw new AirlineNameAlreadyExistsException($name);
        }

        $airline = new Airline();
        $airline->forceFill([
            'name' => $name,
            'description' => $data['description'] ?? '',
            'callsign' => $callsign,
            'money' => $data['money'] ?? 0,
            'is_charter' => (bool) ($data['is_charter'] ?? false),
        ]);

        DB::transaction(function () use ($airline) {
            $this->airlineRepository->saveAirline($airline);
        });

        return $airline;
    }

    public function updateAirline(int $airlineId, array $data): Airline
    {
        $airline = $this->getAirlineById($airlineId);

        $name = array_key_exists('name', $data) ? trim((string) $data['name']) : $airline->name;
        $callsign = array_key_exists('callsign', $data)
            ? strtoupper(trim((string) $data['callsign']))
            : $airline->callsign;

        if ($name !== '' && Airline::where('name', $name)->whereKeyNot($airlineId)->exists()) {
            throw new AirlineNameAlreadyExistsException($name);
        }

        if ($callsign !== '' && Airline::where('callsign', $callsign)->whereKeyNot($airlineId)->exists()) {
            throw new CallsignAlreadyExistsException($callsign);
        }

        $airline->forceFill([
            'name' => $name,
            'description' => $data['description'] ?? $airline->description,
            'callsign' => $callsign,
            'money' => $data['money'] ?? $airline->money,
            'is_charter' => array_key_exists('is_charter', $data) ? (bool) $data['is_charter'] : $airline->is_charter,
        ]);

        DB::transaction(function () use ($airline) {
            $this->airlineRepository->saveAirline($airline);
        });

        return $airline;
    }

    public function deleteAirline(int $airlineId): void
    {
        $airline = $this->getAirlineById($airlineId);

        DB::transaction(function () use ($airline) {
            $airline->users()->detach();
            $airline->aircrafts()->delete();
            $airline->delete();
        });
    }

    public function getAirlinesByScopes(array $scopes): array
    {
        return in_array('*', $scopes, true)
            ? $this->airlineRepository->getAllAirlines()
            : $this->airlineRepository->findByIds($scopes);
    }

    public function getAircrafts(int $airlineId): array
    {
        return $this->aircraftRepository->getAircraftByAirline($airlineId);
    }

    public function getAircraftsFromAirlines(array $airlineIds): array
    {
        $result = [];
        foreach ($airlineIds as $airlineId) {
            array_push($result, ...$this->getAircrafts($airlineId));
        }

        return $result;
    }

    public function getAircraftByAirlinesScopes(array $scopes)
    {
        $airlines = $this->getAirlinesByScopes($scopes);
        $airlineIds = array_map(fn (Airline $airline) => $airline->id, $airlines);

        return $this->getAircraftsFromAirlines($airlineIds);
    }

    public function getUserAirlinesScopes(int $userId): array
    {
        $response = [];
        $airlines = User::where('id', $userId)->first()->airlines->all() ?? [];
        foreach ($airlines as $airline) {
            $response[] = $airline->id;
        }

        return $response;
    }
}
