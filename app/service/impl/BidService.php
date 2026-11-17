<?php

namespace App\service\impl;

use App\Exceptions\AlreadyExistsException;
use App\Exceptions\NotFoundException;
use App\Models\Bid;
use App\repository\interface\IBidRepository;
use App\service\interface\IBidService;

class BidService implements IBidService
{
    private IBidRepository $bidRepository;

    public function __construct(IBidRepository $bidRepository)
    {
        $this->bidRepository = $bidRepository;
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

    public function createBid(int $userId, string $departureIcao, string $arrivalIcao, int $airlineId): void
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
        ]));
    }
}
