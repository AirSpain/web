<?php

use App\Models\FlightTracking;
use App\Models\SimPairingCode;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    withoutRedisPermissions();
    resetLiveStore();
});

it('gives the pilot a one-time pairing code that the listener can use', function () {
    $user = simUser();
    $r = $this->actingAs($user)->postJson('/dashboard/simconnect/pairing-code')->assertCreated();
    expect($r->json('code'))->toMatch('/^[2-9A-HJ-NP-Z]{4}-[2-9A-HJ-NP-Z]{4}$/');
    expect($r->json('expires_in_s'))->toBe(300);
    expect(SimPairingCode::where('user_id', $user->id)->count())->toBe(1);

    $this->postJson('/api/pair', ['code' => $r->json('code'), 'device_name' => 'PC'])->assertCreated()->assertJsonPath('pilot.id', $user->id);
});

it('limits how many codes a pilot can ask for', function () {
    $user = simUser();
    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)->postJson('/dashboard/simconnect/pairing-code')->assertCreated();
    }
    $this->actingAs($user)->postJson('/dashboard/simconnect/pairing-code')->assertStatus(429);
});

it('lists the pilot PCs and unpairs one, which locks the listener out', function () {
    $user = simUser();
    [$device, $token] = pairedDevice($user, 'PC-SALON');
    pairedDevice(simUser(), 'SOMEONE ELSE');
    syncAsOnline($this, $token);

    $this->actingAs($user)->getJson('/dashboard/simconnect/devices')
        ->assertOk()
        ->assertJsonCount(1, 'devices')
        ->assertJsonPath('devices.0.name', 'PC-SALON')
        ->assertJsonPath('devices.0.online', true)
        ->assertJsonPath('devices.0.sim_connected', true);

    $this->actingAs($user)->deleteJson("/dashboard/simconnect/devices/{$device->id}")->assertNoContent();
    syncAsOnline($this, $token)->assertUnauthorized(); // the listener shows the code box again
    $this->actingAs($user)->getJson('/dashboard/simconnect/devices')->assertJsonCount(0, 'devices');
});

it('cannot unpair another pilot PC', function () {
    [$device] = pairedDevice(simUser());
    $this->actingAs(simUser())->deleteJson("/dashboard/simconnect/devices/{$device->id}")->assertNotFound();
    expect($device->fresh()->revoked_at)->toBeNull();
});

it('explains why a flight cannot start', function () {
    $user = simUser();
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertNotFound()->assertJsonPath('error', 'no_bid');

    dispatchedBid($user, ['ofp_id' => null]);
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertStatus(409)->assertJsonPath('error', 'not_dispatched');
});

it('asks to pair when the pilot has no PC (the popup)', function () {
    $user = simUser();
    dispatchedBid($user);
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertStatus(409)->assertJsonPath('error', 'no_device');
});

it('does not start the flight if the listener is offline or the simulator is not running', function () {
    $user = simUser();
    dispatchedBid($user);
    [, $token] = pairedDevice($user);
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertStatus(409)->assertJsonPath('error', 'listener_offline');

    syncAsOnline($this, $token, simConnected: false);
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertStatus(409)->assertJsonPath('error', 'sim_not_running');

    syncAsOnline($this, $token);
    $this->travel(3)->minutes();
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertStatus(409)->assertJsonPath('error', 'listener_offline');
    expect(FlightTracking::count())->toBe(0);
});

it('says why the simulator is not available when the program knows (SimConnect.dll missing)', function () {
    $user = simUser();
    dispatchedBid($user);
    [, $token] = pairedDevice($user);
    syncAsOnline($this, $token, simConnected: false, simProblem: 'simconnect_missing');
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertStatus(409)
        ->assertJsonPath('error', 'sim_not_running')->assertJsonPath('sim_problem', 'simconnect_missing');
    $this->actingAs($user)->getJson('/dashboard/simconnect/devices')->assertJsonPath('devices.0.sim_problem', 'simconnect_missing');

    syncAsOnline($this, $token, simConnected: false, simProblem: 'rm -rf'); // anything else is ignored
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertJsonPath('sim_problem', null);

    syncAsOnline($this, $token); // connected: no problem shown, the flight starts
    $this->actingAs($user)->getJson('/dashboard/simconnect/devices')->assertJsonPath('devices.0.sim_problem', null);
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertCreated();
});

it('starts the flight on the PC that is online with the simulator open', function () {
    $user = simUser();
    $bid = dispatchedBid($user);
    [$device, $token] = pairedDevice($user);
    syncAsOnline($this, $token);

    $r = $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertCreated()
        ->assertJsonPath('tracking.status', 'requested')
        ->assertJsonPath('tracking.flight.label', 'ASP1234')
        ->assertJsonPath('tracking.device.id', $device->id);
    $t = tracking($r->json('tracking.id'));
    expect(isLive($t->id))->toBeTrue()->and(FlightTracking::count())->toBe(0); // in Redis until the flight ends
    expect($t)->bid_id->toBe($bid->id)->departure_icao->toBe('LEMD')->arrival_icao->toBe('EDDB')->ofp_id->toBe('123456');

    // A second click while it is open does not start another one.
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertStatus(409)
        ->assertJsonPath('error', 'already_open')->assertJsonPath('tracking.id', $t->id);
});

it('asks which PC when two have the simulator open, and starts on the chosen one', function () {
    $user = simUser();
    dispatchedBid($user);
    [, $a] = pairedDevice($user, 'A');
    [$b, $bt] = pairedDevice($user, 'B');
    syncAsOnline($this, $a);
    syncAsOnline($this, $bt);
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->assertStatus(409)
        ->assertJsonPath('error', 'choose_device')->assertJsonCount(2, 'devices');
    $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight', ['device_id' => $b->id])->assertCreated()
        ->assertJsonPath('tracking.device.id', $b->id);
});

it('shows the status: requested, then failed if the listener never answers', function () {
    $user = simUser();
    dispatchedBid($user);
    [, $token] = pairedDevice($user);
    syncAsOnline($this, $token);
    $id = $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->json('tracking.id');
    $this->actingAs($user)->getJson("/dashboard/simconnect/trackings/{$id}")->assertJsonPath('tracking.status', 'requested');
    $this->travel(25)->seconds();
    $this->actingAs($user)->getJson("/dashboard/simconnect/trackings/{$id}")
        ->assertJsonPath('tracking.status', 'failed')->assertJsonPath('tracking.fail_reason', 'listener_offline');
    $this->actingAs($user)->getJson('/dashboard/simconnect/trackings/current')->assertJsonPath('tracking', null);
});

it('shows "connected, tracking" with the phase, and the pilot can finish or cancel', function () {
    $user = simUser();
    dispatchedBid($user);
    [, $token] = pairedDevice($user);
    syncAsOnline($this, $token);
    $id = $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->json('tracking.id');
    $this->postJson("/api/trackings/{$id}/accept", ['accepted' => true], listener($token))->assertOk();
    $this->postJson("/api/trackings/{$id}/telemetry", ['samples' => [['lat' => 45, 'lon' => 2, 'phase' => 'cruise']], 'events' => []], listener($token))->assertOk();

    $this->actingAs($user)->getJson('/dashboard/simconnect/trackings/current')
        ->assertJsonPath('tracking.id', $id)->assertJsonPath('tracking.status', 'active')->assertJsonPath('tracking.phase', 'cruise');

    $this->actingAs($user)->postJson("/dashboard/simconnect/trackings/{$id}/finish")->assertJsonPath('tracking.status', 'finish_requested');
    syncAsOnline($this, $token)->assertJsonPath('tracking.status', 'finish_requested'); // "Terminar vuelo" reaches the listener

    $this->actingAs($user)->postJson("/dashboard/simconnect/trackings/{$id}/cancel")->assertJsonPath('tracking.status', 'cancelled');
    syncAsOnline($this, $token)->assertJsonPath('tracking', null);
});

it('keeps each pilot to their own flights', function () {
    $user = simUser();
    dispatchedBid($user);
    [, $token] = pairedDevice($user);
    syncAsOnline($this, $token);
    $id = $this->actingAs($user)->postJson('/dashboard/simconnect/start-flight')->json('tracking.id');
    $this->actingAs(simUser())->getJson("/dashboard/simconnect/trackings/{$id}")->assertNotFound();
    $this->actingAs(simUser())->postJson("/dashboard/simconnect/trackings/{$id}/cancel")->assertNotFound();
});

it('has every text of the SimConnect screens in the four languages', function () {
    // Keys written as T('key') in resources/js/components/simconnect, plus the ones built at run time.
    $keys = ['phase', 'completed', 'cancelled', 'abandoned', 'failed_generic', 'failed_listener_offline', 'failed_sim_not_running',
        'error_listener_offline', 'error_sim_not_running', 'error_not_dispatched', 'error_simconnect_missing', 'error_cannot_connect',
        'device_simconnect_missing', 'device_cannot_connect'];
    foreach (['preflight', 'pushback', 'taxi_out', 'takeoff', 'climb', 'cruise', 'descent', 'approach', 'landing', 'taxi_in', 'arrived'] as $phase) {
        $keys[] = "phase_{$phase}";
    }
    foreach (glob(resource_path('js/components/simconnect/*.tsx')) as $file) {
        preg_match_all("/\\bT\\('([a-z_]+)'/", file_get_contents($file), $m);
        $keys = array_merge($keys, $m[1]);
    }
    $keys = array_unique($keys);
    expect(count($keys))->toBeGreaterThan(40);

    foreach (['es', 'en', 'fr', 'de'] as $locale) {
        $json = json_decode(file_get_contents(lang_path("{$locale}.json")), true);
        foreach ($keys as $key) {
            expect($json)->toHaveKey("simconnect.{$key}");
            expect(trim($json["simconnect.{$key}"]))->not->toBe('', "simconnect.{$key} is empty in {$locale}.json");
        }
    }
    expect(json_decode(file_get_contents(lang_path('es.json')), true)['simconnect.start_flight'])->toBe('Iniciar vuelo');
    expect(json_decode(file_get_contents(lang_path('en.json')), true)['simconnect.start_flight'])->toBe('Start flight');
});
