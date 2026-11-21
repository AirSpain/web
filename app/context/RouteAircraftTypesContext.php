<?php

namespace App\context;

final class RouteAircraftTypesContext
{
    public function __construct(
        public readonly ?float $distance = null,
        public readonly string $departure,
        public readonly string $arrival
    ) {

    }
}
