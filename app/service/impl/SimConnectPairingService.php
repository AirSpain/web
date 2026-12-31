<?php

namespace App\service\impl;

use App\Events\SimDeviceSync;
use App\Models\SimDevice;
use App\Models\SimPairingCode;
use App\Models\User;
use App\service\interface\ISimConnectPairingService;
use Illuminate\Support\Facades\DB;

class SimConnectPairingService implements ISimConnectPairingService
{
    /** No 0/O or 1/I: easy to read and to type. 32^8 ≈ 10^12 codes. */
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function createCode(User $user, ?string $ip): array
    {
        do {
            $raw = '';
            for ($i = 0; $i < 8; $i++) {
                $raw .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = substr($raw, 0, 4).'-'.substr($raw, 4);
            $hash = hash('sha256', $code);
        } while (SimPairingCode::where('code_hash', $hash)->exists());

        $expires = now()->addMinutes((int) config('simconnect.code_ttl_minutes'));
        SimPairingCode::create([
            'user_id' => $user->id,
            'code_hash' => $hash,
            'expires_at' => $expires,
            'created_ip' => $ip,
        ]);

        return ['code' => $code, 'expires_at' => $expires];
    }

    public function pair(string $code, string $deviceName, ?string $appVersion, ?string $os): ?array
    {
        $hash = hash('sha256', self::normalize($code));

        return DB::transaction(function () use ($hash, $deviceName, $appVersion, $os) {
            $row = SimPairingCode::where('code_hash', $hash)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();
            if ($row === null) {
                return null;
            }

            $device = SimDevice::create([
                'user_id' => $row->user_id,
                'name' => mb_substr(trim($deviceName) !== '' ? trim($deviceName) : 'PC', 0, 100),
                'app_version' => $appVersion !== null ? mb_substr($appVersion, 0, 20) : null,
                'os' => $os !== null ? mb_substr($os, 0, 160) : null,
            ]);

            // Works once: only the request that flips used_at wins.
            $won = SimPairingCode::whereKey($row->id)->whereNull('used_at')
                ->update(['used_at' => now(), 'used_by_device_id' => $device->id]);
            if ($won !== 1) {
                $device->delete();

                return null;
            }

            $token = $device->createToken('simconnect', ['simconnect'])->plainTextToken;

            return ['device' => $device, 'token' => $token];
        });
    }

    public function revoke(SimDevice $device): void
    {
        $device->forceFill(['revoked_at' => now()])->save();
        $device->tokens()->delete();
        SimDeviceSync::send($device->id, 'unpaired', null);
    }

    public static function normalize(string $code): string
    {
        $s = strtoupper(preg_replace('/\s+/', '', $code) ?? '');
        if (strlen($s) === 8 && ! str_contains($s, '-')) {
            $s = substr($s, 0, 4).'-'.substr($s, 4);
        }

        return $s;
    }
}
