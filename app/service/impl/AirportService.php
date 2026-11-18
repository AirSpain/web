<?php

namespace App\service\impl;

use App\Exceptions\InvalidAirportIcaoException;
use App\Exceptions\NotFoundException;
use App\Models\Airport;
use App\repository\interface\IAirportRepository;
use App\service\interface\IAirlineService;
use App\service\interface\IAirportService;

class AirportService implements IAirportService
{
    private IAirportRepository $airportRepository;

    public function __construct(IAirportRepository $airportRepository) {
        $this->airportRepository = $airportRepository;
    }

    public function getByIcao(string $icao): Airport
    {
        $airport = $this->airportRepository->findByIcao($icao);
        if($airport == null) {
          throw new InvalidAirportIcaoException($icao);
        }
        return $airport;
    }

    public function getHubs(): array
    {

       return  array_map(function ($hub) {
            return $hub->icao;
        }, $this->airportRepository->findHubs());
    }
}
