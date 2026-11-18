<?php

namespace App\service\impl;

use App\context\RouteCallsignContext;
use App\service\interface\IRouteCallsignStrategy;

final class RouteCallsignFromPilotNumber implements IRouteCallsignStrategy
{
    public function supports(RouteCallsignContext $context): bool
    {
        return true;
    }

    public function generate(RouteCallsignContext $context): string
    {
        return $context->airline_callsign.$context->pilot_number;
    }
}
