<?php

namespace App\Http\Middleware;

use App\service\interface\IBidService;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ShareDashboardData
{
    private IBidService $bidService;

    public function __construct(IBidService $bidService)
    {
        $this->bidService = $bidService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share([
            'hasUserBid' => $this->bidService->hasUserBid($request->user()->id),
        ]);

        return $next($request);
    }
}
