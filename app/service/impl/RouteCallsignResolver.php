<?php

namespace App\service\impl;

use App\context\RouteCallsignContext;
use App\service\interface\IRouteCallsignResolver;
use App\service\interface\IRouteCallsignStrategy;

class RouteCallsignResolver implements IRouteCallsignResolver
{
    /** @param IRouteCallsignStrategy[] $strategies */
    public function __construct(private array $strategies) {}

    public function resolve(RouteCallsignContext $context): string
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($context)) {
                return $strategy->generate($context);
            }
        }
    }
}
