<?php

namespace Modules\Core\Pipelines;

use Closure;
use Modules\Core\DTOs\Payload;

class RunTaggedServicesPipe
{
    public function handle(
        mixed $payload,
        Closure $next,
        string $interfaceTag,
        string $method = 'handle'
    ): mixed {
        $services = app()->tagged($interfaceTag);

        foreach ($services as $service) {
            if ($payload instanceof Payload && $payload->isHalted()) {
                break;
            }

            if (method_exists($service, $method)) {
                $result = $service->{$method}($payload);
                $payload = $result ?? $payload;
            }
        }

        return $next($payload);
    }

    public static function for(string $interfaceTag, string $method = 'handle'): string
    {
        return static::class . ":{$interfaceTag},{$method}";
    }
}
