<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells one paired PC "sync now" over the WebSocket (if there is one). Carries no data: the listener
 * always asks /api/sync. Without a WebSocket the listener polls, so a failed broadcast is harmless.
 */
class SimDeviceSync implements ShouldBroadcastNow
{
    public function __construct(public int $deviceId, public string $reason, public ?string $trackingId) {}

    public static function send(int $deviceId, string $reason, ?string $trackingId): void
    {
        if (! config('simconnect.websocket.enabled')) {
            return;
        }

        try {
            broadcast(new self($deviceId, $reason, $trackingId));
        } catch (Throwable $e) {
            Log::warning('SimConnect: broadcast to device '.$deviceId.' failed; it will see it on its next poll', ['error' => $e->getMessage()]);
        }
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('simconnect.device.'.$this->deviceId);
    }

    public function broadcastAs(): string
    {
        return 'sync';
    }

    public function broadcastWith(): array
    {
        return ['reason' => $this->reason, 'tracking_id' => $this->trackingId];
    }
}
