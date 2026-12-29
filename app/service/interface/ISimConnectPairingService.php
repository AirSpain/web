<?php

namespace App\service\interface;

use App\Models\SimDevice;
use App\Models\User;

interface ISimConnectPairingService
{
    /** A new one-time code for this pilot: ['code' => 'K7QF-3MZX', 'expires_at' => Carbon]. */
    public function createCode(User $user, ?string $ip): array;

    /** Pairs a PC with the code's pilot: ['device' => SimDevice, 'token' => string], or null if the code is wrong, used or expired. */
    public function pair(string $code, string $deviceName, ?string $appVersion, ?string $os): ?array;

    /** Unpairs a PC: no token works any more; the listener shows the code box again. */
    public function revoke(SimDevice $device): void;

    public static function normalize(string $code): string;
}
