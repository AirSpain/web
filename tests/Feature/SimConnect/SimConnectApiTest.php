<?php

use App\Models\Airport;
use App\Models\Bid;
use App\Models\FlightTracking;
use App\Models\FlightTrackingEvent;
use App\Models\FlightTrackingReport;
use App\Models\FlightTrackingSample;
use App\Models\SimPairingCode;
use App\service\interface\IFlightTrackingStore;
use App\service\interface\ISimConnectPairingService;
use App\service\interface\ISimConnectTrackingService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    resetLiveStore();
});

/** A tracking already accepted by the listener (active). */
function activeTracking($test, $user, string $token): FlightTracking
{
    if (! Bid::where('user_id', (string) $user->id)->exists()) {
        dispatchedBid($user);
    }
    syncAsOnline($test, $token);
    $t = app(ISimConnectTrackingService::class)->startFlight($user, null)['tracking'];
    $test->postJson("/api/trackings/{$t->id}/accept", ['sent_at' => now()->toIso8601ZuluString(), 'accepted' => true, 'reason' => null, 'sim' => ['connected' => true]], listener($token))->assertOk();

    return tracking($t->id);
}

// ------------------------------------------------------------------ pairing

it('pairs a PC with a one-time code and returns its own token', function () {
    $user = simUser(['pilot_number' => 7]);
    $code = app(ISimConnectPairingService::class)->createCode($user, '127.0.0.1')['code'];
    expect($code)->toMatch('/^[2-9A-HJ-NP-Z]{4}-[2-9A-HJ-NP-Z]{4}$/');
    expect(SimPairingCode::first()->code_hash)->toBe(hash('sha256', $code)); // only the hash is stored

    $r = $this->postJson('/api/pair', ['code' => $code, 'device_name' => 'PC-SALON', 'app_version' => '0.1.0', 'os' => 'Windows 11']);
    $r->assertCreated()
        ->assertJsonPath('device.name', 'PC-SALON')
        ->assertJsonPath('pilot.id', $user->id)
        ->assertJsonPath('pilot.name', 'Juan Pérez')
        ->assertJsonPath('pilot.callsign', '007');
    expect($r->json('device.id'))->toBeInt();
    expect($r->json('token'))->toContain('|');

    // Works once.
    $this->postJson('/api/pair', ['code' => $code, 'device_name' => 'OTHER'])->assertStatus(422)->assertJsonPath('error', 'invalid_or_expired_code');
});

it('accepts the code typed in lower case and without the dash', function () {
    $user = simUser();
    $code = app(ISimConnectPairingService::class)->createCode($user, null)['code'];
    $this->postJson('/api/pair', ['code' => ' '.strtolower(str_replace('-', '', $code)).' ', 'device_name' => 'PC'])->assertCreated();
});

it('refuses wrong and expired codes plainly', function () {
    $user = simUser();
    $code = app(ISimConnectPairingService::class)->createCode($user, null)['code'];
    $this->travel(6)->minutes();
    $this->postJson('/api/pair', ['code' => $code])->assertStatus(422)->assertJsonPath('error', 'invalid_or_expired_code');
    $this->postJson('/api/pair', ['code' => 'ZZZZ-ZZZZ'])->assertStatus(422);
    $this->postJson('/api/pair', [])->assertStatus(422);
});

it('rate limits guessing', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/pair', ['code' => "AAAA-AAA{$i}"])->assertStatus(422);
    }
    $this->postJson('/api/pair', ['code' => 'AAAA-AAAX'])
        ->assertStatus(429)
        ->assertJsonPath('error', 'too_many_attempts')
        ->assertHeader('Retry-After');
});

it('does not let a pilot token, no token or a revoked PC use the listener API', function () {
    $user = simUser();
    $pilotToken = $user->createToken('web')->plainTextToken;
    $this->postJson('/api/sync', [], listener($pilotToken))->assertUnauthorized();
    $this->postJson('/api/sync', [], ['Accept' => 'application/json'])->assertUnauthorized();

    [$device, $token] = pairedDevice($user);
    syncAsOnline($this, $token)->assertOk();
    app(ISimConnectPairingService::class)->revoke($device);
    syncAsOnline($this, $token)->assertUnauthorized();
});

it('answers 426 to a listener that is too old', function () {
    config(['simconnect.min_client_version' => '9.9.9']);
    [, $token] = pairedDevice(simUser());
    syncAsOnline($this, $token)->assertStatus(426)->assertJsonPath('error', 'upgrade_required');
    $this->postJson('/api/pair', ['code' => 'AAAA-BBBB'], ['X-Client-Version' => '0.1.0'])->assertStatus(426);
});

it('unpairs from the listener', function () {
    [, $token] = pairedDevice(simUser());
    $this->deleteJson('/api/device', [], listener($token))->assertNoContent();
    syncAsOnline($this, $token)->assertUnauthorized();
});

// ------------------------------------------------------------------ sync and wake-up

it('syncs: records the simulator and answers intervals, no websocket and no tracking', function () {
    $user = simUser(['pilot_number' => 42]);
    [$device, $token] = pairedDevice($user);
    syncAsOnline($this, $token)
        ->assertOk()
        ->assertJsonPath('pilot.callsign', '042')
        ->assertJsonPath('device.id', $device->id)
        ->assertJsonPath('poll_interval_s', 5)
        ->assertJsonPath('heartbeat_interval_s', 60)
        ->assertJsonPath('websocket', null)
        ->assertJsonPath('tracking', null);
    $device->refresh();
    expect($device->isOnline())->toBeTrue();
    expect($device->sim_status['product'])->toBe('MSFS 2024');
    expect($device->link)->toBe('polling');
});

it('offers the websocket when it is configured', function () {
    config(['simconnect.websocket' => ['enabled' => true, 'host' => 'ws.air-spain.es', 'port' => 443, 'app_key' => 'k', 'app_secret' => 's']]);
    [$device, $token] = pairedDevice(simUser());
    syncAsOnline($this, $token)
        ->assertJsonPath('websocket.host', 'ws.air-spain.es')
        ->assertJsonPath('websocket.app_key', 'k')
        ->assertJsonPath('websocket.channel', 'private-simconnect.device.'.$device->id);
});

it('authorizes only the PC its own websocket channel, with the Pusher signature', function () {
    config(['simconnect.websocket' => ['enabled' => true, 'host' => 'h', 'port' => 443, 'app_key' => 'key', 'app_secret' => 'secret']]);
    [$device, $token] = pairedDevice(simUser());
    $channel = 'private-simconnect.device.'.$device->id;
    $this->post('/api/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => $channel], listener($token))
        ->assertOk()
        ->assertJsonPath('auth', 'key:'.hash_hmac('sha256', '123.456:'.$channel, 'secret'));
    $this->post('/api/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => 'private-simconnect.device.999'], listener($token))->assertForbidden();
    config(['simconnect.websocket.enabled' => false]);
    $this->post('/api/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => $channel], listener($token))->assertNotFound();
});

it('wakes the listener: sync shows the flight, accept makes it active', function () {
    $user = simUser();
    [$device, $token] = pairedDevice($user);
    dispatchedBid($user);
    syncAsOnline($this, $token);
    $t = app(ISimConnectTrackingService::class)->startFlight($user, null)['tracking'];

    syncAsOnline($this, $token)
        ->assertJsonPath('tracking.id', $t->id)
        ->assertJsonPath('tracking.status', 'requested')
        ->assertJsonPath('tracking.flight.label', 'ASP1234')
        ->assertJsonPath('tracking.flight.departure', 'LEMD')
        ->assertJsonPath('tracking.flight.arrival', 'EDDB')
        ->assertJsonPath('tracking.sample_interval_s', 5);

    $this->postJson("/api/trackings/{$t->id}/accept", ['accepted' => true, 'sim' => ['connected' => true]], listener($token))
        ->assertOk()->assertJsonPath('status', 'active');
    expect(tracking($t->id)->status)->toBe('active');
    $this->postJson("/api/trackings/{$t->id}/accept", ['accepted' => true], listener($token))->assertStatus(409);
});

it('records a declined wake-up with its reason', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    dispatchedBid($user);
    syncAsOnline($this, $token);
    $t = app(ISimConnectTrackingService::class)->startFlight($user, null)['tracking'];
    $this->postJson("/api/trackings/{$t->id}/accept", ['accepted' => false, 'reason' => 'sim_not_running'], listener($token))->assertOk();
    expect(tracking($t->id))->status->toBe('failed')->fail_reason->toBe('sim_not_running');
});

it('does not let another PC accept the flight', function () {
    $user = simUser();
    [, $token] = pairedDevice($user, 'A');
    [, $other] = pairedDevice($user, 'B');
    dispatchedBid($user);
    syncAsOnline($this, $token);
    $t = app(ISimConnectTrackingService::class)->startFlight($user, null)['tracking'];
    $this->postJson("/api/trackings/{$t->id}/accept", ['accepted' => true], listener($other))->assertStatus(410);
});

// ------------------------------------------------------------------ telemetry

it('stores samples and events, and a resent event only once', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    $e = simEvent(['type' => 'touchdown', 'data' => ['vs_fpm' => -142, 'g_peak' => 1.24]]);
    $body = ['sent_at' => now()->toIso8601ZuluString(), 'samples' => [['seq' => 1, 't' => '2026-12-29T10:15:30.123Z', 'lat' => 52.36, 'lon' => 13.5, 'alt_msl_ft' => 157, 'on_ground' => true, 'phase' => 'landing']], 'events' => [$e]];

    $this->postJson("/api/trackings/{$t->id}/telemetry", $body, listener($token))
        ->assertOk()->assertJsonPath('acked_event_ids', [$e['id']])->assertJsonPath('rejected', [])->assertJsonPath('sample_interval_s', 5);
    $this->postJson("/api/trackings/{$t->id}/telemetry", $body, listener($token))->assertOk()->assertJsonPath('acked_event_ids', [$e['id']]);

    // During the flight nothing reaches MySQL: it is all in Redis.
    expect(FlightTrackingEvent::count())->toBe(0)->and(FlightTrackingSample::count())->toBe(0)->and(FlightTracking::count())->toBe(0);
    $events = liveStore()->hGetAll("simconnect:tracking:{$t->id}:events");
    expect($events)->toHaveCount(1);
    expect(json_decode(json_decode($events[$e['id']], true)['data'], true)['vs_fpm'])->toBe(-142);
    $samples = liveStore()->lRange("simconnect:tracking:{$t->id}:samples", 0, -1);
    expect($samples)->toHaveCount(2);
    expect(json_decode($samples[0], true)['phase'])->toBe('landing');
});

it('rejects a bad event without failing the batch', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    $good = simEvent();
    $noType = simEvent(['type' => null]);
    $badTime = simEvent(['t' => 'yesterday-ish?']);
    $r = $this->postJson("/api/trackings/{$t->id}/telemetry", ['samples' => [], 'events' => [$good, $noType, $badTime]], listener($token))->assertOk();
    expect($r->json('acked_event_ids'))->toBe([$good['id']]);
    expect(collect($r->json('rejected'))->pluck('id')->all())->toBe([$noType['id'], $badTime['id']]);
    expect(array_keys(liveStore()->hGetAll("simconnect:tracking:{$t->id}:events")))->toBe([$good['id']]);
});

it('answers 410 for a cancelled or unknown flight', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    app(ISimConnectTrackingService::class)->cancel($t);
    $this->postJson("/api/trackings/{$t->id}/telemetry", ['events' => [simEvent()]], listener($token))->assertStatus(410);
    $this->postJson('/api/trackings/01JNOTAREALTRACKING0000000/telemetry', ['events' => []], listener($token))->assertStatus(410);
    $this->postJson("/api/trackings/{$t->id}/report", ['id' => (string) Str::uuid7()], listener($token))->assertStatus(410);
});

it('accepts late data for an abandoned flight and marks it', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    $this->travel(400)->minutes();
    app(ISimConnectTrackingService::class)->expire();
    expect(tracking($t->id)->status)->toBe('abandoned');
    syncAsOnline($this, $token)->assertJsonPath('tracking', null);

    $e = simEvent();
    $this->postJson("/api/trackings/{$t->id}/telemetry", ['events' => [$e]], listener($token))->assertOk()->assertJsonPath('acked_event_ids', [$e['id']]);
    $this->postJson("/api/trackings/{$t->id}/report", ['id' => (string) Str::uuid7(), 'reason' => 'arrived', 'event_ids' => [$e['id']]], listener($token))
        ->assertOk()->assertJsonPath('status', 'accepted');
    expect(tracking($t->id))->status->toBe('completed')->late_data->toBeTrue();
});

it('takes pending data from a PC the same pilot paired again, but not from another pilot', function () {
    $user = simUser();
    [$old, $token] = pairedDevice($user, 'OLD');
    $t = activeTracking($this, $user, $token);
    app(ISimConnectPairingService::class)->revoke($old);
    [, $again] = pairedDevice($user, 'SAME PILOT');
    [, $stranger] = pairedDevice(simUser(), 'OTHER PILOT');
    $this->postJson("/api/trackings/{$t->id}/telemetry", ['events' => [simEvent()]], listener($stranger))->assertStatus(410);
    $this->postJson("/api/trackings/{$t->id}/telemetry", ['events' => [simEvent()]], listener($again))->assertOk();
});

// ------------------------------------------------------------------ final report

it('accepts a complete report and completes the flight; a resend gets the same answer', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    $events = [simEvent(['type' => 'out']), simEvent(['type' => 'takeoff']), simEvent(['type' => 'touchdown'])];
    $this->postJson("/api/trackings/{$t->id}/telemetry", ['events' => $events], listener($token))->assertOk();
    $report = ['id' => (string) Str::uuid7(), 'report_seq' => 1, 'reason' => 'arrived', 'times' => ['out' => 'x'], 'event_ids' => array_column($events, 'id'), 'rejected_event_ids' => [], 'lost_event_ids' => []];

    $this->postJson("/api/trackings/{$t->id}/report", $report, listener($token))->assertOk()->assertJsonPath('status', 'accepted');
    expect(tracking($t->id))->status->toBe('completed')->needs_review->toBeFalse();
    $this->postJson("/api/trackings/{$t->id}/report", $report, listener($token))->assertOk()->assertJsonPath('status', 'accepted');
    expect(FlightTrackingReport::count())->toBe(1);
    expect(FlightTrackingReport::first()->payload['times']['out'])->toBe('x'); // kept as sent
    syncAsOnline($this, $token)->assertJsonPath('tracking', null); // the listener goes back to sleep
});

it('asks once for missing events, then accepts and marks the flight for review', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    $sent = simEvent();
    $this->postJson("/api/trackings/{$t->id}/telemetry", ['events' => [$sent]], listener($token))->assertOk();
    $neverArrived = (string) Str::uuid7();
    $report = ['id' => (string) Str::uuid7(), 'reason' => 'arrived', 'event_ids' => [$sent['id'], $neverArrived]];

    $this->postJson("/api/trackings/{$t->id}/report", $report, listener($token))
        ->assertStatus(409)->assertJsonPath('error', 'missing_events')->assertJsonPath('missing_event_ids', [$neverArrived]);
    expect(app(IFlightTrackingStore::class)->findReport($report['id'])->answer)->toBe('missing_events'); // kept (in Redis) before it is accepted
    expect(FlightTrackingReport::count())->toBe(0);

    $this->postJson("/api/trackings/{$t->id}/report", $report, listener($token))->assertOk()->assertJsonPath('status', 'accepted');
    expect(tracking($t->id))->status->toBe('completed')->needs_review->toBeTrue();
});

it('does not ask for events the listener declares lost or rejected', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    $lost = (string) Str::uuid7();
    $rejected = (string) Str::uuid7();
    $this->postJson("/api/trackings/{$t->id}/report", ['id' => (string) Str::uuid7(), 'reason' => 'arrived', 'event_ids' => [$lost, $rejected], 'lost_event_ids' => [$lost], 'rejected_event_ids' => [$rejected]], listener($token))
        ->assertOk()->assertJsonPath('status', 'accepted');
    expect(tracking($t->id)->needs_review)->toBeTrue();
});

it('refuses an unreadable report with 422', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    $this->postJson("/api/trackings/{$t->id}/report", ['no' => 'id'], listener($token))->assertStatus(422);
    $this->call('POST', "/api/trackings/{$t->id}/report", [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer '.$token, 'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], '{not json')
        ->assertStatus(422);
});

it('answers keep_tracking for an arrival away from the booked airport when configured', function () {
    Schema::create('airports', function ($t) {
        $t->string('icao')->primary();
        $t->string('name')->nullable();
        $t->double('latitude');
        $t->double('longitude');
    });
    Airport::create(['icao' => 'EDDB', 'name' => 'Berlin', 'latitude' => 52.3667, 'longitude' => 13.5033]);
    config(['simconnect.keep_tracking_if_away_nm' => 5]);
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);

    // A fuel stop in Leipzig: the flight goes on.
    $this->postJson("/api/trackings/{$t->id}/report", ['id' => (string) Str::uuid7(), 'reason' => 'arrived', 'position' => ['in' => ['lat' => 51.42, 'lon' => 12.24]]], listener($token))
        ->assertOk()->assertJsonPath('status', 'keep_tracking');
    expect(tracking($t->id)->status)->toBe('active');

    // Then Berlin: done.
    $this->postJson("/api/trackings/{$t->id}/report", ['id' => (string) Str::uuid7(), 'reason' => 'arrived', 'position' => ['in' => ['lat' => 52.37, 'lon' => 13.51]]], listener($token))
        ->assertOk()->assertJsonPath('status', 'accepted');
    expect(tracking($t->id)->status)->toBe('completed');
});

// ------------------------------------------------------------------ a whole flight

it('runs a whole flight as the listener would', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    dispatchedBid($user);
    syncAsOnline($this, $token)->assertJsonPath('tracking', null);
    $t = app(ISimConnectTrackingService::class)->startFlight($user, null)['tracking'];
    $id = syncAsOnline($this, $token)->json('tracking.id');
    $this->postJson("/api/trackings/{$id}/accept", ['accepted' => true], listener($token))->assertOk();
    syncAsOnline($this, $token)->assertJsonPath('tracking.status', 'active');

    $ids = [];
    foreach (['tracking_started', 'out', 'takeoff', 'touchdown', 'in'] as $type) {
        $e = simEvent(['type' => $type]);
        $ids[] = $e['id'];
        $this->postJson("/api/trackings/{$id}/telemetry", ['samples' => [['lat' => 40.4, 'lon' => -3.5]], 'events' => [$e]], listener($token))->assertOk();
    }
    $this->postJson("/api/trackings/{$id}/report", ['id' => (string) Str::uuid7(), 'reason' => 'arrived', 'event_ids' => $ids], listener($token))
        ->assertOk()->assertJsonPath('status', 'accepted');
    syncAsOnline($this, $token)->assertJsonPath('tracking', null);
    expect(tracking($t->id))->status->toBe('completed')->flight_label->toBe('ASP1234');
    expect(FlightTrackingEvent::where('tracking_id', $id)->count())->toBe(5);
});

// ------------------------------------------------------------------ Redis while flying, MySQL at the end

it('keeps the flight only in Redis while it is open and moves everything to MySQL when it ends', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    $e = simEvent(['type' => 'touchdown', 'data' => ['vs_fpm' => -150]]);
    $this->postJson("/api/trackings/{$t->id}/telemetry", ['samples' => [['seq' => 1, 'lat' => 40.4, 'lon' => -3.5, 'phase' => 'cruise'], ['seq' => 2, 'lat' => 40.5, 'lon' => -3.6, 'phase' => 'descent']], 'events' => [$e]], listener($token))->assertOk();
    $missing = ['id' => (string) Str::uuid7(), 'reason' => 'arrived', 'event_ids' => [$e['id'], (string) Str::uuid7()]];
    $this->postJson("/api/trackings/{$t->id}/report", $missing, listener($token))->assertStatus(409);

    expect(isLive($t->id))->toBeTrue();
    expect(FlightTracking::count())->toBe(0)->and(FlightTrackingEvent::count())->toBe(0)
        ->and(FlightTrackingSample::count())->toBe(0)->and(FlightTrackingReport::count())->toBe(0);
    expect(tracking($t->id)->status)->toBe('active');
    expect(app(ISimConnectTrackingService::class)->describe(tracking($t->id))['phase'])->toBe('descent');

    $this->postJson("/api/trackings/{$t->id}/report", $missing, listener($token))->assertOk()->assertJsonPath('status', 'accepted');

    // Ended: everything is in MySQL, nothing left in Redis.
    expect(isLive($t->id))->toBeFalse()->and(liveKeyCount())->toBe(0);
    $row = FlightTracking::findOrFail($t->id);
    expect($row)->status->toBe('completed')->needs_review->toBeTrue()->user_id->toBe($user->id)->flight_label->toBe('ASP1234')
        ->and($row->requested_at)->not->toBeNull()->and($row->accepted_at)->not->toBeNull()->and($row->ended_at)->not->toBeNull();
    expect(FlightTrackingEvent::where('tracking_id', $t->id)->pluck('id')->all())->toBe([$e['id']]);
    expect(FlightTrackingEvent::find($e['id'])->data['vs_fpm'])->toBe(-150);
    expect(FlightTrackingSample::where('tracking_id', $t->id)->orderBy('seq')->pluck('phase')->all())->toBe(['cruise', 'descent']);
    expect(FlightTrackingReport::where('tracking_id', $t->id)->count())->toBe(1);
    expect(FlightTrackingReport::find($missing['id']))->answer->toBe('accepted')->missing_rounds->toBe(1);
    expect(app(ISimConnectTrackingService::class)->describe(tracking($t->id))['phase'])->toBe('descent'); // read back from MySQL

    // A resend of the same report after the move still gets the same answer.
    $this->postJson("/api/trackings/{$t->id}/report", $missing, listener($token))->assertOk()->assertJsonPath('status', 'accepted');
    expect(FlightTrackingReport::count())->toBe(1);
});

it('moves cancelled and failed flights to MySQL too, and late data of an abandoned one goes straight there', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $t = activeTracking($this, $user, $token);
    app(ISimConnectTrackingService::class)->cancel($t);
    expect(isLive($t->id))->toBeFalse()->and(FlightTracking::find($t->id)->status)->toBe('cancelled');

    syncAsOnline($this, $token);
    $failed = app(ISimConnectTrackingService::class)->startFlight($user, null)['tracking'];
    $this->postJson("/api/trackings/{$failed->id}/accept", ['accepted' => false, 'reason' => 'sim_not_running'], listener($token))->assertOk();
    expect(isLive($failed->id))->toBeFalse()->and(FlightTracking::find($failed->id)->status)->toBe('failed');

    $abandoned = activeTracking($this, $user, $token);
    $this->travel(400)->minutes();
    app(ISimConnectTrackingService::class)->expire();
    expect(isLive($abandoned->id))->toBeFalse()->and(FlightTracking::find($abandoned->id)->status)->toBe('abandoned');
    $late = simEvent();
    $this->postJson("/api/trackings/{$abandoned->id}/telemetry", ['samples' => [['lat' => 1, 'lon' => 2]], 'events' => [$late]], listener($token))->assertOk();
    expect(FlightTrackingEvent::find($late['id']))->not->toBeNull();
    expect(FlightTrackingSample::where('tracking_id', $abandoned->id)->count())->toBe(1);
    expect(liveKeyCount())->toBe(0);
});

it('does not take the same event id for two flights, in Redis or in MySQL', function () {
    $user = simUser();
    [, $token] = pairedDevice($user);
    $first = activeTracking($this, $user, $token);
    $e = simEvent();
    $this->postJson("/api/trackings/{$first->id}/telemetry", ['events' => [$e]], listener($token))->assertOk();
    $this->postJson("/api/trackings/{$first->id}/report", ['id' => (string) Str::uuid7(), 'reason' => 'arrived', 'event_ids' => [$e['id']]], listener($token))->assertOk();

    $second = activeTracking($this, $user, $token);
    $this->postJson("/api/trackings/{$second->id}/telemetry", ['events' => [$e]], listener($token))
        ->assertOk()->assertJsonPath('rejected.0.reason', 'id belongs to another flight');
    $other = simEvent();
    $this->postJson("/api/trackings/{$second->id}/telemetry", ['events' => [$other]], listener($token))->assertOk();
    $third = FlightTracking::query()->where('id', '!=', $first->id)->count(); // the second flight is still only in Redis
    expect($third)->toBe(0);
});
