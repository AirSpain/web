<?php

namespace App\dto;

use App\Models\Airport;

class DestinationDTO
{
    public function __construct(
        public readonly Airport $airport,
        public readonly ?RouteDTO $route = null,
    ) {}
}
