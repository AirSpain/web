<?php

namespace App\service\impl;

use App\context\RouteCallsignContext;
use App\service\interface\IRouteCallsignStrategy;

final class RouteCallsignFromRouteNumber implements IRouteCallsignStrategy
{

    public function supports(RouteCallsignContext $context): bool
    {
        return $context->route_code !== null;
    }

    public function generate(RouteCallsignContext $context): string
    {
        return $context->airline_callsign . $context->route_code;
    }
}
