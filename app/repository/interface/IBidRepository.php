<?php

namespace App\repository\interface;

use App\Models\Bid;
use Illuminate\Support\Collection;

interface IBidRepository
{
    public function saveBid(Bid $bid ) : void;

    public function findBidById(int $id) : Bid;

    public function removeBid(int $id) : void;

    public function findBidByUserId(int $userId) : Bid | null;

    public function findBiddedAircraft() : Collection ;
}
