<?php

namespace App\Http\Controllers\SimConnect;

use App\Http\Controllers\Controller;
use App\Models\FlightTracking;
use App\Models\SimDevice;
use App\service\impl\SimConnectTrackingService;
use App\service\interface\ISimConnectPairingService;
use App\service\interface\ISimConnectTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * What the flight page needs: pairing codes, the pilot's PCs, Start flight and the flight's status.
 */
class SimConnectDashboardController extends Controller
{
    public function __construct(
        private readonly ISimConnectPairingService $pairing,
        private readonly ISimConnectTrackingService $tracking,
    ) {}

    public function pairingCode(Request $request): JsonResponse
    {
        $c = $this->pairing->createCode($request->user(), $request->ip());

        return response()->json([
            'code' => $c['code'],
            'expires_at' => SimConnectTrackingService::iso($c['expires_at']),
            'expires_in_s' => (int) config('simconnect.code_ttl_minutes') * 60,
        ], 201);
    }

    public function devices(Request $request): JsonResponse
    {
        $devices = SimDevice::where('user_id', $request->user()->id)->whereNull('revoked_at')->orderByDesc('last_seen_at')->get();

        return response()->json(['devices' => $devices->map(fn (SimDevice $d) => SimConnectTrackingService::deviceForWeb($d))->values()]);
    }

    public function revokeDevice(Request $request, int $device): Response
    {
        $d = SimDevice::where('user_id', $request->user()->id)->whereNull('revoked_at')->findOrFail($device);
        $this->pairing->revoke($d);

        return response()->noContent();
    }

    public function startFlight(Request $request): JsonResponse
    {
        $request->validate(['device_id' => ['nullable', 'integer']]);
        $result = $this->tracking->startFlight($request->user(), $request->integer('device_id') ?: null);
        if (isset($result['tracking']) && ! isset($result['error'])) {
            return response()->json(['tracking' => $this->tracking->describe($result['tracking'])], 201);
        }

        $body = ['error' => $result['error']];
        if (isset($result['tracking'])) {
            $body['tracking'] = $this->tracking->describe($result['tracking']);
        }
        if (array_key_exists('sim_problem', $result)) {
            $body['sim_problem'] = $result['sim_problem'];
        }
        if (isset($result['devices'])) {
            $body['devices'] = collect($result['devices'])->map(fn (SimDevice $d) => SimConnectTrackingService::deviceForWeb($d))->values();
        }

        return response()->json($body, $result['error'] === 'no_bid' ? 404 : 409);
    }

    public function show(Request $request, string $tracking): JsonResponse
    {
        $t = $this->mine($request, $tracking);
        $this->tracking->expire($t);

        return response()->json(['tracking' => $this->tracking->describe($this->tracking->find($t->id) ?? $t)]);
    }

    public function current(Request $request): JsonResponse
    {
        $t = $this->tracking->openTrackingFor($request->user());
        if ($t !== null) {
            $this->tracking->expire($t);
            $t = $this->tracking->find($t->id);
        }

        return response()->json(['tracking' => $t ? $this->tracking->describe($t) : null]);
    }

    public function cancel(Request $request, string $tracking): JsonResponse
    {
        $t = $this->mine($request, $tracking);
        $this->tracking->cancel($t);

        return response()->json(['tracking' => $this->tracking->describe($this->tracking->find($t->id) ?? $t)]);
    }

    public function finish(Request $request, string $tracking): JsonResponse
    {
        $t = $this->mine($request, $tracking);
        $this->tracking->requestFinish($t);

        return response()->json(['tracking' => $this->tracking->describe($this->tracking->find($t->id) ?? $t)]);
    }

    /** The pilot's own flight, from Redis while open or MySQL once ended; 404 otherwise. */
    private function mine(Request $request, string $id): FlightTracking
    {
        $t = $this->tracking->find($id);
        abort_if($t === null || (int) $t->user_id !== (int) $request->user()->id, 404);

        return $t;
    }
}
