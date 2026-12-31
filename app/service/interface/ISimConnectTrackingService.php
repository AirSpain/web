<?php

namespace App\service\interface;

use App\Models\FlightTracking;
use App\Models\SimDevice;
use App\Models\User;

interface ISimConnectTrackingService
{
    /** "Start flight" from the web. Returns ['tracking' => FlightTracking] or ['error' => code, ...]. */
    public function startFlight(User $user, ?int $deviceId): array;

    /** The listener's heartbeat; returns the sync response body. */
    public function sync(SimDevice $device, array $body): array;

    /** Returns [httpStatus, body]. */
    public function accept(SimDevice $device, string $trackingId, array $body): array;

    /** Returns [httpStatus, body]. */
    public function telemetry(SimDevice $device, string $trackingId, array $body): array;

    /** Returns [httpStatus, body]. */
    public function report(SimDevice $device, string $trackingId, mixed $body): array;

    public function cancel(FlightTracking $tracking): void;

    public function requestFinish(FlightTracking $tracking): void;

    /** Requested too long without an answer: failed. Active without data too long: abandoned. */
    public function expire(?FlightTracking $only = null): void;

    public function openTrackingFor(User $user): ?FlightTracking;

    /** A flight by id: from Redis while open, from MySQL once ended. */
    public function find(string $id): ?FlightTracking;

    /** For the web page: status, phase and the PC. */
    public function describe(FlightTracking $tracking): array;
}
