<?php

namespace App\service\interface;

use App\context\RouteCallsignContext;

interface IRouteCallsignResolver
{
    public function resolve(RouteCallsignContext $context) : string;
}
