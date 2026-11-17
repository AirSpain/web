<?php

namespace App\service\interface;

use App\Models\Bid;

interface IBidService
{
    public function getBidByUserId(int $userId): Bid;

    public function hasUserBid(int $userId): bool;

    public function createBid(int $userId, string $departureIcao, string $arrivalIcao, int $airlineId): void;
}
