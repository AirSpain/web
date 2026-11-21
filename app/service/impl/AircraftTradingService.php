<?php

namespace App\service\impl;

use App\dto\AircraftDTO;
use App\Exceptions\AlreadyExistsException;
use App\Exceptions\NotEnoughMoney;
use App\Models\Aircraft;
use App\repository\interface\IAircraftRepository;
use App\repository\interface\IAircraftTypeRepository;
use App\repository\interface\IAirlineRepository;
use App\service\interface\IAircraftTradingService;
use Illuminate\Support\Facades\DB;

class AircraftTradingService implements IAircraftTradingService
{
    private IAirlineRepository $airlineRepository;

    private IAircraftRepository $aircraftRepository;

    public function __construct(IAirlineRepository $airlineRepository,
        IAircraftRepository $aircraftRepository,
        IAircraftTypeRepository $aircraftTypeRepository
    ) {
        $this->airlineRepository = $airlineRepository;
        $this->aircraftRepository = $aircraftRepository;
        $this->aircraftTypeRepository = $aircraftTypeRepository;
    }

    public function sellAircraft(int $aircraftId): void
    {
        DB::transaction(function () use ($aircraftId) {
            $aircraft = $this->aircraftRepository->getAircraftById($aircraftId);
            $price = $aircraft->AircraftType()->first()->price;
            $airline = $aircraft->airline()->firstOrFail();
            $this->aircraftRepository->removeAircraftById($aircraft->id);
            $this->airlineRepository->updateAirlineMoney($airline, $airline->money + $price);
        });

    }

    public function buyAircraft(int $aircraftTypeId, int $airlineId, string $registration, ?string $aircraftName = null): void
    {
        if ($this->aircraftRepository->getAircraftByRegistration($registration) !== null) {
            throw new AlreadyExistsException('Aircraft', ['registration' => $registration]);
        }

        if ($aircraftName !== null && $this->aircraftRepository->findAircraftByName($aircraftName) !== null) {
            throw new AlreadyExistsException('Aircraft', ['name' => $aircraftName]);
        }

        DB::transaction(function () use ($aircraftTypeId, $airlineId, $registration, $aircraftName) {
            $aircraftType = $this->aircraftTypeRepository->findAircraftTypeById($aircraftTypeId);
            $airline = $this->airlineRepository->getAirlineById($airlineId);
            if ($airline->money < $aircraftType->price && $airline->money >= 0) {
                throw new NotEnoughMoney($aircraftType->price);
            }

            $this->airlineRepository->updateAirlineMoney($airline, $airline->money - $aircraftType->price);

            $this->aircraftRepository->saveAircraft(new Aircraft([
                'aircraft_type_id' => $aircraftTypeId,
                'airline_id' => $airlineId,
                'registration' => $registration,
                'name' => $aircraftName,
            ]));
        });

    }

    public function editAircraft(AircraftDTO $aircraftDTO): void
    {
        $aircraft = $this->aircraftRepository->getAircraftById($aircraftDTO->id);

        $sameRegistration = $this->aircraftRepository->getAircraftByRegistration($aircraftDTO->registration);
        if ($sameRegistration !== null && $sameRegistration->id !== $aircraft->id) {
            throw new AlreadyExistsException('Aircraft', ['registration' => $aircraftDTO->registration]);
        }

        if ($aircraftDTO->name !== '') {
            $sameName = $this->aircraftRepository->findAircraftByName($aircraftDTO->name);
            if ($sameName !== null && $sameName->id !== $aircraft->id) {
                throw new AlreadyExistsException('Aircraft', ['name' => $aircraftDTO->name]);
            }
        }

        DB::transaction(function () use ($aircraft, $aircraftDTO) {
            $aircraft->forceFill([
                'airline_id' => $aircraftDTO->airlineId,
                'aircraft_type_id' => $aircraftDTO->aircraftTypeId,
                'registration' => $aircraftDTO->registration,
                'name' => $aircraftDTO->name,
            ]);
            $this->aircraftRepository->saveAircraft($aircraft);
        });
    }
}
