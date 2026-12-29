<?php

namespace App\Http\Controllers\SimConnect;

use App\Http\Controllers\Controller;
use App\Models\SimDevice;
use App\service\impl\SimConnectTrackingService;
use App\service\interface\ISimConnectPairingService;
use App\service\interface\ISimConnectTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The API AirSpainSimConnect talks to (docs/api.md of the listener). Everything but /pair needs the PC's token.
 */
class SimConnectApiController extends Controller
{
    public function __construct(
        private readonly ISimConnectPairingService $pairing,
        private readonly ISimConnectTrackingService $tracking,
    ) {}

    public function pair(Request $request): JsonResponse
    {
        $code = $request->input('code');
        if (! is_string($code) || trim($code) === '') {
            return response()->json(['error' => 'invalid_or_expired_code'], 422);
        }

        $result = $this->pairing->pair(
            $code,
            (string) $request->input('device_name', 'PC'),
            is_string($request->input('app_version')) ? $request->input('app_version') : null,
            is_string($request->input('os')) ? $request->input('os') : null,
        );
        if ($result === null) {
            return response()->json(['error' => 'invalid_or_expired_code'], 422);
        }

        /** @var SimDevice $device */
        $device = $result['device'];

        return response()->json([
            'token' => $result['token'],
            'device' => ['id' => $device->id, 'name' => $device->name],
            'pilot' => SimConnectTrackingService::pilot($device->user),
        ], 201);
    }

    public function sync(Request $request): JsonResponse
    {
        return response()->json($this->tracking->sync($request->user(), $request->json()->all()));
    }

    /** Pusher-protocol channel authorization for Reverb or Pusher: only the PC's own channel. */
    public function broadcastingAuth(Request $request): JsonResponse
    {
        /** @var SimDevice $device */
        $device = $request->user();
        $socketId = (string) $request->input('socket_id', '');
        $channel = (string) $request->input('channel_name', '');
        $ws = config('simconnect.websocket');
        if (! ($ws['enabled'] ?? false) || empty($ws['app_key']) || empty($ws['app_secret'])) {
            return response()->json(['error' => 'websocket_disabled'], 404);
        }
        if ($channel !== $device->channelName() || ! preg_match('/^\d+\.\d+$/', $socketId)) {
            return response()->json(['error' => 'forbidden_channel'], 403);
        }

        return response()->json(['auth' => $ws['app_key'].':'.hash_hmac('sha256', $socketId.':'.$channel, $ws['app_secret'])]);
    }

    public function accept(Request $request, string $tracking): JsonResponse
    {
        [$status, $body] = $this->tracking->accept($request->user(), $tracking, $request->json()->all());

        return response()->json($body, $status);
    }

    public function telemetry(Request $request, string $tracking): JsonResponse
    {
        [$status, $body] = $this->tracking->telemetry($request->user(), $tracking, $request->json()->all());

        return response()->json($body, $status);
    }

    public function report(Request $request, string $tracking): JsonResponse
    {
        $decoded = json_decode($request->getContent(), true);
        [$status, $body] = $this->tracking->report($request->user(), $tracking, $decoded);

        return response()->json($body, $status);
    }

    public function unpair(Request $request): Response
    {
        $this->pairing->revoke($request->user());

        return response()->noContent();
    }
}
