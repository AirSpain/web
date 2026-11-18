<?php

namespace App\service\interface;

use App\context\RouteCallsignContext;

interface IRouteCallsignStrategy
{
    public function supports(RouteCallsignContext $context): bool;
    public function generate(RouteCallsignContext $context) : string;
}
