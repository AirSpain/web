<?php

namespace App\context;

class RouteCallsignContext
{
    public function __construct(
        public readonly int     $pilot_number,
        public readonly string  $airline_callsign,
        public readonly ?string $route_code  = null,
    ) {}
}
