<?php

namespace App\service\impl;

use App\Models\Aircraft;
use App\Models\AircraftType;
use App\Models\Bid;
use App\repository\interface\IAircraftRepository;
use App\repository\interface\IBidRepository;
use App\service\interface\IFlightDispatchService;
use App\service\interface\ISimbriefService;
use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class FlightDisptachService implements IFlightDispatchService
{
    public function __construct(
        private readonly ISimbriefService $simbrief,
        private readonly IBidRepository $bidRepostory,
        private readonly IAircraftRepository $aircraftRepository,
    )
    {
    }

    public function dispatch(int $aircraftId , Bid $bid, array $alternates = []): array
    {
        $aircraft = $this->aircraftRepository->getAircraftById($aircraftId);
        $aircraftType = $aircraft->aircraftType
            ?? throw new Exception("El avión {$aircraft->id} no tiene tipo asignado.");

        $signedData =  $this->simbrief->sign(
            $aircraftType,
            $aircraft->registration,
            $bid->route_callsign,
            $bid->departure_icao,
            $bid->arrival_icao,
            $alternates
        );

        $bid->ofp_id = $signedData['ofp_id'];
        $bid->aircraft_id = $aircraftId;

        $this->bidRepostory->saveBid($bid);

        return $signedData;
    }

    public function getOfp(Bid $bid): ?array
    {
        if (!$bid->ofp_id) {
            return null;
        }

        $key = "simbrief.ofp.{$bid->ofp_id}";

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $ofp = $this->simbrief->fetchOfp($bid->ofp_id);
        if ($ofp === null) {
            return null;
        }


        $ofp = Arr::only($ofp, ['general', 'origin', 'destination', 'times', 'fuel', 'weights', 'files']);

        Cache::put($key, $ofp, now()->addHours(6));

        return $ofp;
    }
}
