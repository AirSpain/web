<?php

use App\Models\Bid;
use App\Models\SimDevice;
use App\Models\User;
use App\service\interface\IPermissionService;
use App\service\interface\ISimConnectPairingService;
use Illuminate\Support\Str;

function simUser(array $attrs = []): User
{
    static $n = 1;

    return User::factory()->create(array_merge([
        'name' => 'Juan',
        'surname' => 'Pérez',
        'pilot_number' => $n++,
        'country_code' => 724,
        'nearest_icao' => 'LEMD',
    ], $attrs));
}

/** Pairs a PC for the user through the real service. Returns [SimDevice, token]. */
function pairedDevice(User $user, string $name = 'PC-SALON'): array
{
    $svc = app(ISimConnectPairingService::class);
    $code = $svc->createCode($user, '127.0.0.1')['code'];
    $r = $svc->pair($code, $name, '0.1.0', 'Windows 11');

    return [$r['device'], $r['token']];
}

function dispatchedBid(User $user, array $attrs = []): Bid
{
    $bid = new Bid(array_merge([
        'user_id' => (string) $user->id,
        'departure_icao' => 'LEMD',
        'arrival_icao' => 'EDDB',
        'airline_id' => 1,
        'route_callsign' => 'ASP1234',
        'aircraft_id' => 3,
    ], $attrs));
    $bid->ofp_id = array_key_exists('ofp_id', $attrs) ? $attrs['ofp_id'] : '123456'; // null = not dispatched
    $bid->save();

    return $bid;
}

function listener(string $token): array
{
    // The test client keeps the authenticated user between requests; a real request starts fresh.
    app('auth')->forgetGuards();

    return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json', 'X-Client-Version' => '0.1.0'];
}

/** The listener says it is online with the simulator open. */
function syncAsOnline($test, string $token, bool $simConnected = true)
{
    return $test->postJson('/api/sync', [
        'sent_at' => now()->toIso8601ZuluString(),
        'app_version' => '0.1.0',
        'link' => 'polling',
        'sim' => ['connected' => $simConnected, 'product' => 'MSFS 2024', 'state' => 'in_flight', 'paused' => false],
        'local_tracking' => null,
    ], listener($token));
}

function simEvent(array $attrs = []): array
{
    static $seq = 1;

    return array_merge([
        'id' => (string) Str::uuid7(),
        'seq' => $seq++,
        'type' => 'phase_changed',
        't' => '2026-12-29T10:15:30.123Z',
        'phase' => 'cruise',
        'data' => ['from' => 'climb', 'to' => 'cruise'],
        'snapshot' => null,
    ], $attrs);
}

/** The dashboard pages share permissions through Redis; tests do not have Redis. */
function withoutRedisPermissions(): void
{
    $fake = Mockery::mock(IPermissionService::class);
    $fake->shouldReceive('getPermissionsNames')->andReturn([]);
    app()->instance(IPermissionService::class, $fake);
}
