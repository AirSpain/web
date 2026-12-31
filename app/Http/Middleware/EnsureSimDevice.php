<?php

namespace App\Http\Middleware;

use App\Models\SimDevice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only a paired, not revoked PC may use the listener API: a pilot's own API token (/api/login) does not.
 */
class EnsureSimDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $device = $request->user();
        if (! $device instanceof SimDevice || $device->revoked_at !== null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
