<?php

namespace App\service\interface;

use App\Models\FlightTracking;
use App\Models\FlightTrackingReport;

/**
 * Where flights followed by AirSpain ACARS live: in Redis while the flight is open, in MySQL once it
 * ended. See App\service\impl\FlightTrackingStore.
 */
interface IFlightTrackingStore
{
    /** A new flight: written to Redis only. */
    public function create(array $attributes): FlightTracking;

    /** From Redis if the flight is still open there, otherwise from MySQL. */
    public function find(string $id): ?FlightTracking;

    public function findLive(string $id): ?FlightTracking;

    /** true while the flight lives in Redis. */
    public function isLive(FlightTracking $t): bool;

    /** Saves the changed columns where the flight lives. */
    public function save(FlightTracking $t): void;

    public function openForUser(int $userId): ?FlightTracking;

    public function openForDevice(int $deviceId): ?FlightTracking;

    /** @return list<FlightTracking> every flight still in Redis */
    public function live(): array;

    /** @return array<string, string> event id => tracking id, for the ids already stored anywhere */
    public function eventOwners(array $ids): array;

    public function addEvent(FlightTracking $t, array $row): void;

    /** @return list<string> which of these event ids this flight has */
    public function eventIdsOf(FlightTracking $t, array $ids): array;

    public function addSamples(FlightTracking $t, array $rows): void;

    public function latestPhase(FlightTracking $t): ?string;

    public function findReport(string $id): ?FlightTrackingReport;

    public function saveReport(FlightTracking $t, FlightTrackingReport $r): void;

    /** Once a flight in Redis has ended (completed, cancelled, failed or abandoned): everything to MySQL. */
    public function moveToDatabaseIfEnded(FlightTracking $t): void;

    public function moveToDatabase(string $id): void;
}
