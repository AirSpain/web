<?php

namespace App\service\impl;

use App\Events\SimDeviceSync;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\FlightTracking;
use App\Models\FlightTrackingReport;
use App\Models\SimDevice;
use App\Models\User;
use App\service\interface\IFlightTrackingStore;
use App\service\interface\ISimConnectTrackingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * The server side of AirSpain ACARS (contract: docs/api.md of the listener). The listener only
 * reports facts; checking and scoring stay in the web.
 */
class SimConnectTrackingService implements ISimConnectTrackingService
{
    /** Flights live in Redis while open and move to MySQL when they end (see FlightTrackingStore). */
    public function __construct(private readonly IFlightTrackingStore $store) {}

    public function startFlight(User $user, ?int $deviceId): array
    {
        $bid = Bid::where('user_id', (string) $user->id)->first();
        if ($bid === null) {
            return ['error' => 'no_bid'];
        }
        if (empty($bid->ofp_id)) {
            return ['error' => 'not_dispatched'];
        }

        $devices = SimDevice::where('user_id', $user->id)->whereNull('revoked_at')->get();
        if ($devices->isEmpty()) {
            return ['error' => 'no_device'];
        }

        $result = DB::transaction(function () use ($user, $bid, $devices, $deviceId) {
            User::whereKey($user->id)->lockForUpdate()->first(); // one "Start flight" at a time per pilot
            $this->expire();
            if ($open = $this->openTrackingFor($user)) {
                return ['error' => 'already_open', 'tracking' => $open];
            }

            if ($deviceId !== null) {
                $device = $devices->firstWhere('id', $deviceId);
                if ($device === null) {
                    return ['error' => 'unknown_device'];
                }
            } else {
                $online = $devices->filter(fn (SimDevice $d) => $d->isOnline());
                if ($online->isEmpty()) {
                    return ['error' => 'listener_offline'];
                }
                $withSim = $online->filter(fn (SimDevice $d) => $d->isSimConnected());
                if ($withSim->count() > 1) {
                    return ['error' => 'choose_device', 'devices' => $withSim->values()];
                }
                $device = $withSim->first() ?? $online->first();
            }

            if (! $device->isOnline()) {
                return ['error' => 'listener_offline'];
            }
            if (! $device->isSimConnected()) {
                // The program may say why (SimConnect.dll missing, or the simulator refusing the connection).
                return ['error' => 'sim_not_running', 'sim_problem' => $device->sim_status['problem'] ?? null];
            }

            $tracking = $this->store->create([
                'user_id' => $user->id,
                'device_id' => $device->id,
                'bid_id' => $bid->id,
                'flight_label' => $bid->route_callsign,
                'departure_icao' => $bid->departure_icao,
                'arrival_icao' => $bid->arrival_icao,
                'airline_id' => $bid->airline_id,
                'aircraft_id' => $bid->aircraft_id,
                'ofp_id' => $bid->ofp_id,
                'status' => FlightTracking::REQUESTED,
                'sample_interval_s' => (int) config('simconnect.sample_interval_s'),
                'requested_at' => now(),
            ]);

            return ['tracking' => $tracking];
        });

        if (isset($result['tracking']) && $result['tracking']->status === FlightTracking::REQUESTED) {
            SimDeviceSync::send((int) $result['tracking']->device_id, 'tracking_requested', $result['tracking']->id);
        }

        return $result;
    }

    public function sync(SimDevice $device, array $body): array
    {
        $device->forceFill([
            'last_seen_at' => now(),
            'link' => in_array($body['link'] ?? null, ['websocket', 'polling'], true) ? $body['link'] : null,
            'sim_status' => is_array($body['sim'] ?? null) ? $this->trimSim($body['sim']) : null,
            'app_version' => isset($body['app_version']) ? mb_substr((string) $body['app_version'], 0, 20) : $device->app_version,
        ])->save();

        $user = $device->user;
        $tracking = $this->store->openForDevice($device->id);

        $ws = config('simconnect.websocket');
        $websocket = ($ws['enabled'] ?? false) && ! empty($ws['host']) && ! empty($ws['app_key'])
            ? ['host' => $ws['host'], 'port' => (int) $ws['port'], 'app_key' => $ws['app_key'], 'channel' => $device->channelName()]
            : null;

        return [
            'server_time' => self::iso(now()),
            'pilot' => self::pilot($user),
            'device' => ['id' => $device->id, 'name' => $device->name],
            'heartbeat_interval_s' => (int) config('simconnect.heartbeat_interval_s'),
            'poll_interval_s' => (int) config('simconnect.poll_interval_s'),
            'websocket' => $websocket,
            'tracking' => $tracking?->toListener(),
        ];
    }

    public function accept(SimDevice $device, string $trackingId, array $body): array
    {
        $tracking = $this->store->find($trackingId);
        if ($tracking === null || (int) $tracking->device_id !== (int) $device->id) {
            return [410, ['error' => 'unknown_tracking']];
        }
        if ($tracking->status !== FlightTracking::REQUESTED) {
            return [409, ['error' => 'not_requested', 'status' => $tracking->status]];
        }

        if (($body['accepted'] ?? false) === true) {
            $tracking->forceFill(['status' => FlightTracking::ACTIVE, 'accepted_at' => now(), 'last_data_at' => now()]);
        } else {
            $reason = is_string($body['reason'] ?? null) ? mb_substr($body['reason'], 0, 40) : 'declined';
            $tracking->forceFill(['status' => FlightTracking::FAILED, 'fail_reason' => $reason, 'ended_at' => now()]);
        }
        $this->store->save($tracking);
        $this->store->moveToDatabaseIfEnded($tracking);
        if (is_array($body['sim'] ?? null)) {
            $device->forceFill(['sim_status' => $this->trimSim($body['sim']), 'last_seen_at' => now()])->save();
        }

        return [200, ['status' => $tracking->status]];
    }

    public function telemetry(SimDevice $device, string $trackingId, array $body): array
    {
        $tracking = $this->trackingForData($device, $trackingId);
        if ($tracking === null) {
            return [410, ['error' => 'cancelled_or_unknown']];
        }

        $now = now();
        $rows = [];
        foreach (is_array($body['samples'] ?? null) ? $body['samples'] : [] as $s) {
            if (! is_array($s) || ! is_numeric($s['lat'] ?? null) || ! is_numeric($s['lon'] ?? null)) {
                continue; // a broken position sample is dropped; samples may be lost
            }
            $rows[] = [
                'tracking_id' => $tracking->id,
                'seq' => is_int($s['seq'] ?? null) ? $s['seq'] : null,
                't' => self::parseTime($s['t'] ?? null),
                'lat' => (float) $s['lat'],
                'lon' => (float) $s['lon'],
                'alt_msl_ft' => is_numeric($s['alt_msl_ft'] ?? null) ? (float) $s['alt_msl_ft'] : null,
                'gs_kt' => is_numeric($s['gs_kt'] ?? null) ? (float) $s['gs_kt'] : null,
                'vs_fpm' => is_numeric($s['vs_fpm'] ?? null) ? (float) $s['vs_fpm'] : null,
                'on_ground' => is_bool($s['on_ground'] ?? null) ? $s['on_ground'] : null,
                'phase' => is_string($s['phase'] ?? null) ? mb_substr($s['phase'], 0, 20) : null,
                'payload' => json_encode($s),
                'created_at' => $now,
            ];
        }
        $this->store->addSamples($tracking, $rows);

        $acked = [];
        $rejected = [];
        $events = is_array($body['events'] ?? null) ? $body['events'] : [];
        $ids = array_values(array_filter(array_map(fn ($e) => is_array($e) && is_string($e['id'] ?? null) ? strtolower($e['id']) : null, $events)));
        $known = $this->store->eventOwners($ids);
        foreach ($events as $e) {
            $id = is_array($e) && is_string($e['id'] ?? null) ? strtolower($e['id']) : null;
            if ($id === null || ! Str::isUuid($id)) {
                continue; // without an id there is nothing to acknowledge or reject
            }
            $problem = $this->eventProblem($e);
            if ($problem !== null) {
                $rejected[] = ['id' => $id, 'reason' => $problem];

                continue;
            }
            if (isset($known[$id])) {
                if ((string) $known[$id] === (string) $tracking->id) {
                    $acked[] = $id; // a resend: already stored
                } else {
                    $rejected[] = ['id' => $id, 'reason' => 'id belongs to another flight'];
                }

                continue;
            }
            $this->store->addEvent($tracking, [
                'id' => $id,
                'tracking_id' => $tracking->id,
                'seq' => is_int($e['seq'] ?? null) ? $e['seq'] : null,
                'type' => $e['type'],
                't' => self::parseTime($e['t']),
                'phase' => is_string($e['phase'] ?? null) ? mb_substr($e['phase'], 0, 20) : null,
                'data' => isset($e['data']) ? json_encode($e['data']) : null,
                'snapshot' => isset($e['snapshot']) ? json_encode($e['snapshot']) : null,
                'received_at' => $now,
            ]);
            $known[$id] = $tracking->id;
            $acked[] = $id;
        }

        $tracking->forceFill([
            'last_data_at' => $now,
            'late_data' => $tracking->late_data || $tracking->status === FlightTracking::ABANDONED,
        ]);
        $this->store->save($tracking);

        return [200, ['acked_event_ids' => $acked, 'rejected' => $rejected, 'sample_interval_s' => $tracking->sample_interval_s]];
    }

    public function report(SimDevice $device, string $trackingId, mixed $body): array
    {
        $tracking = $this->trackingForData($device, $trackingId);
        if ($tracking === null) {
            return [410, ['error' => 'cancelled_or_unknown']];
        }
        if (! is_array($body) || ! is_string($body['id'] ?? null) || ! Str::isUuid($body['id'])) {
            return [422, ['error' => 'unreadable_report']];
        }

        $reportId = strtolower($body['id']);
        $report = $this->store->findReport($reportId);
        if ($report !== null && (string) $report->tracking_id !== (string) $tracking->id) {
            return [422, ['error' => 'report id belongs to another flight']];
        }
        if ($report !== null && in_array($report->answer, ['accepted', 'keep_tracking'], true)) {
            return [200, ['status' => $report->answer]]; // a resend gets the same answer
        }

        // Kept before it is validated.
        $report ??= new FlightTrackingReport(['id' => $reportId, 'tracking_id' => $tracking->id]);
        $report->fill([
            'report_seq' => is_int($body['report_seq'] ?? null) ? $body['report_seq'] : 1,
            'reason' => is_string($body['reason'] ?? null) ? mb_substr($body['reason'], 0, 30) : null,
            'payload' => $body,
            'received_at' => now(),
        ]);
        $report->missing_rounds ??= 0;
        $this->store->saveReport($tracking, $report);

        $listed = self::uuids($body['event_ids'] ?? []);
        $rejected = self::uuids($body['rejected_event_ids'] ?? []);
        $lost = self::uuids($body['lost_event_ids'] ?? []);
        $excused = array_flip(array_merge($rejected, $lost));
        $have = array_flip($this->store->eventIdsOf($tracking, $listed));
        $missing = array_values(array_filter($listed, fn ($id) => ! isset($have[$id]) && ! isset($excused[$id])));

        if ($missing !== [] && $report->missing_rounds < (int) config('simconnect.report_missing_rounds')) {
            $report->forceFill(['answer' => 'missing_events', 'missing_rounds' => $report->missing_rounds + 1, 'missing_event_ids' => $missing]);
            $this->store->saveReport($tracking, $report);

            return [409, ['error' => 'missing_events', 'missing_event_ids' => $missing]];
        }

        $review = $missing !== [] || $lost !== [] || $rejected !== [];
        $answer = $this->keepTracking($tracking, $body) ? 'keep_tracking' : 'accepted';
        $report->forceFill([
            'answer' => $answer,
            'needs_review' => $review,
            'missing_event_ids' => $missing === [] ? null : $missing,
            'accepted_at' => now(),
        ]);
        $this->store->saveReport($tracking, $report);

        $tracking->forceFill([
            'needs_review' => $tracking->needs_review || $review,
            'late_data' => $tracking->late_data || $tracking->status === FlightTracking::ABANDONED,
            'last_data_at' => now(),
        ]);
        if ($answer === 'accepted') {
            $tracking->status = FlightTracking::COMPLETED;
            $tracking->ended_at = now();
        }
        $this->store->save($tracking);
        $this->store->moveToDatabaseIfEnded($tracking); // the flight ended: everything goes to MySQL

        return [200, ['status' => $answer]];
    }

    public function cancel(FlightTracking $tracking): void
    {
        if (! $tracking->isOpen()) {
            return;
        }
        $tracking->forceFill(['status' => FlightTracking::CANCELLED, 'ended_at' => now()]);
        $this->store->save($tracking);
        $this->store->moveToDatabaseIfEnded($tracking);
        if ($tracking->device_id !== null) {
            SimDeviceSync::send($tracking->device_id, 'cancelled', $tracking->id);
        }
    }

    public function requestFinish(FlightTracking $tracking): void
    {
        if ($tracking->status !== FlightTracking::ACTIVE) {
            return;
        }
        $tracking->forceFill(['status' => FlightTracking::FINISH_REQUESTED]);
        $this->store->save($tracking);
        if ($tracking->device_id !== null) {
            SimDeviceSync::send($tracking->device_id, 'finish_requested', $tracking->id);
        }
    }

    /** An unanswered wake-up fails; a flight with no data for hours is abandoned. Both then move to MySQL. */
    public function expire(?FlightTracking $only = null): void
    {
        $requestedBefore = now()->subSeconds((int) config('simconnect.request_timeout_s'));
        $staleBefore = now()->subMinutes((int) config('simconnect.abandon_after_minutes'));
        $trackings = $only === null ? $this->store->live() : array_filter([$this->store->findLive($only->id)]);
        foreach ($trackings as $t) {
            if ($t->status === FlightTracking::REQUESTED && $t->requested_at < $requestedBefore) {
                $t->forceFill(['status' => FlightTracking::FAILED, 'fail_reason' => 'listener_offline', 'ended_at' => now()]);
            } elseif (in_array($t->status, [FlightTracking::ACTIVE, FlightTracking::FINISH_REQUESTED], true) && $t->last_data_at !== null && $t->last_data_at < $staleBefore) {
                $t->forceFill(['status' => FlightTracking::ABANDONED, 'ended_at' => now()]);
            } else {
                continue;
            }
            $this->store->save($t);
            $this->store->moveToDatabaseIfEnded($t);
        }
    }

    public function openTrackingFor(User $user): ?FlightTracking
    {
        return $this->store->openForUser($user->id);
    }

    public function find(string $id): ?FlightTracking
    {
        return $this->store->find($id);
    }

    public function describe(FlightTracking $tracking): array
    {
        $phase = $this->store->latestPhase($tracking);
        $device = $tracking->device;

        return [
            'id' => $tracking->id,
            'status' => $tracking->status,
            'fail_reason' => $tracking->fail_reason,
            'phase' => $phase,
            'flight' => ['label' => $tracking->flight_label, 'departure' => $tracking->departure_icao, 'arrival' => $tracking->arrival_icao],
            'device' => $device ? self::deviceForWeb($device) : null,
            'requested_at' => self::iso($tracking->requested_at),
            'accepted_at' => $tracking->accepted_at ? self::iso($tracking->accepted_at) : null,
            'last_data_at' => $tracking->last_data_at ? self::iso($tracking->last_data_at) : null,
            'needs_review' => $tracking->needs_review,
        ];
    }

    public static function deviceForWeb(SimDevice $d): array
    {
        return [
            'id' => $d->id,
            'name' => $d->name,
            'online' => $d->isOnline(),
            'sim_connected' => $d->isOnline() && $d->isSimConnected(),
            'sim_product' => $d->sim_status['product'] ?? null,
            'sim_state' => $d->sim_status['state'] ?? null,
            'sim_problem' => $d->isOnline() && ! $d->isSimConnected() ? ($d->sim_status['problem'] ?? null) : null,
            'app_version' => $d->app_version,
            'last_seen_at' => $d->last_seen_at ? self::iso($d->last_seen_at) : null,
        ];
    }

    public static function pilot(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => trim($user->name.' '.($user->surname ?? '')),
            'callsign' => $user->pilot_number, // the pilot number, e.g. "007"
        ];
    }

    // ---------------------------------------------------------------- helpers

    /** Data is the pilot's: a PC the same pilot paired again may still deliver it. 410 only if cancelled or unknown. */
    private function trackingForData(SimDevice $device, string $trackingId): ?FlightTracking
    {
        $t = $this->store->find($trackingId);
        if ($t === null || (int) $t->user_id !== (int) $device->user_id || $t->status === FlightTracking::CANCELLED) {
            return null;
        }

        return $t;
    }

    private function eventProblem(array $e): ?string
    {
        if (! is_string($e['type'] ?? null) || $e['type'] === '' || mb_strlen($e['type']) > 40) {
            return 'missing or invalid type';
        }
        if (self::parseTime($e['t'] ?? null) === null) {
            return 'missing or invalid t';
        }
        if (isset($e['seq']) && ! is_int($e['seq'])) {
            return 'invalid seq';
        }
        if (isset($e['data']) && ! is_array($e['data'])) {
            return 'invalid data';
        }

        return null;
    }

    /** Only what the web shows about the simulator; never anything large. */
    private function trimSim(array $sim): array
    {
        $sim = array_intersect_key($sim, array_flip(['connected', 'product', 'version', 'state', 'paused', 'aircraft', 'position', 'problem']));
        if (isset($sim['problem']) && ! in_array($sim['problem'], ['simconnect_missing', 'cannot_connect'], true)) {
            unset($sim['problem']);
        }

        return $sim;
    }

    private function keepTracking(FlightTracking $tracking, array $body): bool
    {
        $nm = config('simconnect.keep_tracking_if_away_nm');
        if ($nm === null || $nm === '' || ($body['reason'] ?? null) !== 'arrived') {
            return false;
        }
        $in = $body['position']['in'] ?? null;
        if (! is_array($in) || ! is_numeric($in['lat'] ?? null) || ! is_numeric($in['lon'] ?? null)) {
            return false;
        }
        try {
            $airport = Airport::find($tracking->arrival_icao);
        } catch (Throwable) {
            return false;
        }
        if ($airport === null) {
            return false;
        }

        return self::distanceNm((float) $in['lat'], (float) $in['lon'], $airport->latitude, $airport->longitude) > (float) $nm;
    }

    public static function distanceNm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $a = sin(($p2 - $p1) / 2) ** 2 + cos($p1) * cos($p2) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;

        return 2 * 3440.065 * asin(min(1, sqrt($a)));
    }

    private static function uuids(mixed $list): array
    {
        if (! is_array($list)) {
            return [];
        }

        return array_values(array_unique(array_map('strtolower', array_filter($list, fn ($x) => is_string($x) && Str::isUuid($x)))));
    }

    public static function parseTime(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->utc();
        } catch (Throwable) {
            return null;
        }
    }

    public static function iso(\DateTimeInterface $t): string
    {
        return Carbon::instance($t)->utc()->format('Y-m-d\TH:i:s.v\Z');
    }
}
