<?php

namespace App\service\interface;

use App\Models\Airport;

interface IPilotService
{
    public function setPilot(int $userId, int $airlineId): void;
    public function getPilotLocation(int $userId, int $airlineId): Airport | null;
    public function setPilotLocation(int $userId, int $airlineId, string $location): void;
}
