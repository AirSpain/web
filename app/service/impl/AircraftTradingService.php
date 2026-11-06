<?php

namespace App\service\impl;

use App\enum\Currency;
use App\Exceptions\NotEnoughMoney;
use App\Models\Aircraft;
use App\repository\interface\IAircraftRepository;
use App\repository\interface\IAircraftTypeRepository;
use App\repository\interface\IAirlineRepository;
use App\service\interface\IAircraftTradingService;
use App\service\interface\IMoneyConversionService;

class AircraftTradingService implements IAircraftTradingService
{
    private IAirlineRepository $airlineRepository;

    private IAircraftRepository $aircraftRepository;

    private IMoneyConversionService $moneyConversionService;

    public function __construct(IAirlineRepository $airlineRepository,
        IAircraftRepository $aircraftRepository,
        IMoneyConversionService $moneyConversionService,
        IAircraftTypeRepository $aircraftTypeRepository
    ) {
        $this->airlineRepository = $airlineRepository;
        $this->aircraftRepository = $aircraftRepository;
        $this->moneyConversionService = $moneyConversionService;
        $this->aircraftTypeRepository = $aircraftTypeRepository;
    }

    public function sellAircraft(int $aircraftId, int $airlineId): void
    {
        $aircraft = $this->aircraftRepository->findAircraftOnAirline($aircraftId, $airlineId);
        $price = $aircraft->AircraftType()->first()->price;

        $airline = $this->airlineRepository->getAirlineById($airlineId);
        $this->airlineRepository->updateAirlineMoney($airline, $airline->money + $price);


    }

    public function buyAircraft(int $aircraftTypeId, int $airlineId, string $registration): void
    {
        $aircraftType = $this->aircraftTypeRepository->findAircraftTypeById($aircraftTypeId);
        $airline = $this->airlineRepository->getAirlineById($airlineId);

        if ($aircraftType->price > 0) {
            $price = $airline->currency == Currency::US_DOLLAR->value
                ? $aircraftType->price
                : $this->moneyConversionService->convertFromUSD($airline->currency, $aircraftType->price);

            if ($airline->money < $price) {
                throw new NotEnoughMoney($price);
            }
        }

        $this->aircraftRepository->saveAircraft(new Aircraft([
            'aircraft_type_id' => $aircraftTypeId,
            'airline_id' => $airlineId,
            'registration' => $registration,
        ]));

    }
}
