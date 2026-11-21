<?php

namespace App\service\interface;

use App\Models\Aircraft;
use App\Models\Bid;

interface IFlightDispatchService {
    public function dispatch(int  $aircraftId, Bid $bid): array;
    public function getOfp(Bid $bid): ?array;

}
