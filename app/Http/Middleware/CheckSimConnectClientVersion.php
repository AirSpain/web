<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 426 for a listener older than simconnect.min_client_version. The listener keeps its data and asks the pilot to update.
 */
class CheckSimConnectClientVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $min = config('simconnect.min_client_version');
        if ($min) {
            $have = (string) $request->header('X-Client-Version', '');
            if ($have === '' || version_compare($have, $min, '<')) {
                return response()->json(['error' => 'upgrade_required', 'min_version' => $min], 426);
            }
        }

        return $next($request);
    }
}
