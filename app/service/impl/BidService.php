<?php

namespace App\service\impl;

use App\Exceptions\AlreadyExistsException;
use App\Exceptions\NotFoundException;
use App\Models\Bid;
use App\repository\interface\IAircraftRepository;
use App\repository\interface\IAircraftTypeRepository;
use App\repository\interface\IBidRepository;
use App\service\interface\IBidService;

class BidService implements IBidService
{
    private IBidRepository $bidRepository;

    private IAircraftTypeRepository $aircraftTypeRepository;

    private IAircraftRepository $aircraftRepository;

    public function __construct(IBidRepository $bidRepository, IAircraftTypeRepository $aircraftTypeRepository, IAircraftRepository $aircraftRepository)
    {
        $this->bidRepository = $bidRepository;
        $this->aircraftTypeRepository = $aircraftTypeRepository;
        $this->aircraftRepository = $aircraftRepository;
    }

    public function getBidByUserId(int $userId): Bid
    {
        $bid = $this->bidRepository->findBidByUserId($userId);
        throw_if(is_null($bid), new NotFoundException('Bid', [
            'userId' => $userId,
        ]));

        return $bid;
    }

    public function hasUserBid(int $userId): bool
    {
        return $this->bidRepository->findBidByUserId($userId) !== null;
    }

    public function createBid(int $userId, string $departureIcao, string $arrivalIcao, int $airlineId, string $route_callsign): void
    {
        if ($this->hasUserBid($userId)) {
            throw new AlreadyExistsException('bid', [
                'userId' => $userId,
            ]);
        }
        $this->bidRepository->saveBid(new Bid([
            'user_id' => $userId,
            'departure_icao' => $departureIcao,
            'arrival_icao' => $arrivalIcao,
            'airline_id' => $airlineId,
            'route_callsign' => $route_callsign,
        ]));
    }

    public function getAvailableAircraftTypes(float $distance): array
    {
        return $this->aircraftTypeRepository->getAllAircraftTypes();
    }

    public function getAvailableAircrafts(array $aircraftTypes): array
    {
        $biddedIds = array_flip(
            $this->bidRepository->findBiddedAircraft()->pluck('id')->all()
        );

        $aircrafts = [];
        foreach ($aircraftTypes as $aircraftType) {
            foreach ($this->aircraftRepository->getAircraftsByType($aircraftType->id) as $aircraft) {
                if (! isset($biddedIds[$aircraft->id])) {
                    $aircrafts[] = $aircraft;
                }
            }
        }

        return $aircrafts;
    }

    public function removeBidByUserId(int $userId) : void {
        $bid = $this->bidRepository->findBidByUserId($userId);
        $this->bidRepository->removeBid($bid->id);
    }
}
