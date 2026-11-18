<?php

namespace App\pipes;
use Closure;
class RunTaggedServicesPipe
{
    public function handle(
        mixed $payload,
        Closure $next,
        string $interfaceTag,
        string $method = 'handle'
    ): mixed {
        // Obtiene todas las instancias registradas bajo esta interfaz en los módulos activos
        $services = app()->tagged($interfaceTag);

        foreach ($services as $service) {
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
