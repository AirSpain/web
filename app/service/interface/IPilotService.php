<?php

namespace App\service\interface;

use App\Models\Airport;

interface IPilotService
{
    public function setPilot(int $userId, int $airlineId, ?string $location): void;
    public function getPilotLocation(int $userId, int $airlineId): Airport | null;

    public function userHasPilot(int $userId, int $airlineId): bool;

    /**
     * Jumpseat: the pilot travels to another airport in this airline only (airline_user.location).
     * Returns null when done, or why not: "not_a_pilot", "unknown_airport" or "has_bid".
     */
    public function jumpseat(int $userId, int $airlineId, string $icao): ?string;
}
