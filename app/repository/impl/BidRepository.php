<?php

namespace App\repository\impl;

use App\Models\Bid;
use App\repository\interface\IBidRepository;
use Illuminate\Support\Collection;

class BidRepository implements IBidRepository
{

    public function saveBid(Bid $bid): void
    {
        $bid->save();
    }

    public function findBidById(int $id): Bid
    {
        return Bid::where('id', $id)->first();
    }

    public function removeBid(int $id): void
    {
        $this->findBidById($id)->delete();
    }

    public function findBidByUserId(int $userId): Bid | null
    {
        return Bid::where('user_id', $userId)->first();
    }
    public function findBiddedAircraft(): Collection
    {
        return Bid::query()
            ->whereNotNull('aircraft_id')
            ->with('aircraft')
            ->get()
            ->pluck('aircraft')
            ->unique('id')
            ->values();
    }
}
