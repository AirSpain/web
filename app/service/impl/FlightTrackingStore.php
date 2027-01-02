<?php

namespace App\service\impl;

use App\Models\FlightTracking;
use App\Models\FlightTrackingEvent;
use App\Models\FlightTrackingReport;
use App\Models\FlightTrackingSample;
use App\service\interface\IFlightTrackingStore;
use App\service\interface\ILiveKeyValue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Where a FlightTracking and its events, samples and reports live.
 *
 * While the flight is open they live only in Redis (database 2, see config/simconnect.php): nothing
 * is written to MySQL during the flight. When the flight ends (report accepted, cancelled, failed or
 * abandoned) everything is copied to the MySQL tables in one transaction and removed from Redis.
 * Late data for a flight that already ended (an abandoned one) goes straight to MySQL.
 *
 * A tracking read from Redis is a FlightTracking that does not "exist" for Eloquent ($exists false):
 * it is saved with save() here, never with Eloquent's own save().
 *
 * Redis keys (inside the connection's prefix):
 *   simconnect:trackings                    set of the trackings in Redis
 *   simconnect:tracking:{id}                hash of its columns
 *   simconnect:tracking:{id}:events         hash event id => row (JSON)
 *   simconnect:tracking:{id}:samples        list of rows (JSON)
 *   simconnect:tracking:{id}:reports        hash report id => row (JSON)
 *   simconnect:user:{id}:trackings          set, to find a pilot's open flight
 *   simconnect:device:{id}:trackings        set, to find a PC's open flight
 *   simconnect:event-owner, :report-owner   hash id => tracking id (an id is never used for two flights)
 */
class FlightTrackingStore implements IFlightTrackingStore
{
    private const P = 'simconnect:';

    public function __construct(private readonly ILiveKeyValue $kv) {}

    // ---------------------------------------------------------------- trackings

    public function create(array $attributes): FlightTracking
    {
        $t = new FlightTracking;
        $t->forceFill($attributes);
        $t->setAttribute($t->getKeyName(), $t->newUniqueId());
        $t->updateTimestamps();
        $this->kv->hSetMany($this->key($t->id), self::encode($t->getAttributes()));
        $this->index($t);
        $t->syncOriginal();

        return $t;
    }

    public function find(string $id): ?FlightTracking
    {
        return $this->findLive($id) ?? FlightTracking::find($id);
    }

    public function findLive(string $id): ?FlightTracking
    {
        $raw = $this->kv->hGetAll($this->key($id));
        if ($raw === []) {
            return null;
        }
        $t = new FlightTracking;
        $t->setRawAttributes($raw, true); // strings, as Redis keeps them; the model's casts read them

        return $t;
    }

    public function isLive(FlightTracking $t): bool
    {
        return ! $t->exists;
    }

    public function save(FlightTracking $t): void
    {
        if (! $this->isLive($t)) {
            $t->save();

            return;
        }
        $t->updateTimestamps();
        $dirty = $t->getDirty();
        $nulls = array_keys(array_filter($dirty, fn ($v) => $v === null));
        $this->kv->hSetMany($this->key($t->id), self::encode($dirty));
        $this->kv->hDel($this->key($t->id), ...$nulls);
        $t->syncOriginal();
    }

    public function openForUser(int $userId): ?FlightTracking
    {
        return $this->latestOpen($this->kv->sMembers(self::P."user:{$userId}:trackings"));
    }

    public function openForDevice(int $deviceId): ?FlightTracking
    {
        return $this->latestOpen($this->kv->sMembers(self::P."device:{$deviceId}:trackings"));
    }

    public function live(): array
    {
        return array_values(array_filter(array_map(fn ($id) => $this->findLive($id), $this->kv->sMembers(self::P.'trackings'))));
    }

    // ---------------------------------------------------------------- events

    public function eventOwners(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $owners = FlightTrackingEvent::whereIn('id', $ids)->pluck('tracking_id', 'id')->map(fn ($v) => (string) $v)->all();
        foreach ($ids as $id) {
            if (! isset($owners[$id]) && ($owner = $this->kv->hGet(self::P.'event-owner', $id)) !== null) {
                $owners[$id] = $owner;
            }
        }

        return $owners;
    }

    public function addEvent(FlightTracking $t, array $row): void
    {
        if (! $this->isLive($t)) {
            FlightTrackingEvent::insertOrIgnore([$row]);

            return;
        }
        $this->kv->hSetMany($this->key($t->id).':events', [$row['id'] => json_encode(self::rowForStorage($row))]);
        $this->kv->hSetMany(self::P.'event-owner', [$row['id'] => (string) $t->id]);
    }

    public function eventIdsOf(FlightTracking $t, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        if (! $this->isLive($t)) {
            return FlightTrackingEvent::where('tracking_id', $t->id)->whereIn('id', $ids)->pluck('id')->all();
        }

        return array_values(array_filter($ids, fn ($id) => $this->kv->hGet($this->key($t->id).':events', $id) !== null));
    }

    // ---------------------------------------------------------------- samples

    public function addSamples(FlightTracking $t, array $rows): void
    {
        if ($rows === []) {
            return;
        }
        if (! $this->isLive($t)) {
            foreach (array_chunk($rows, 200) as $chunk) {
                FlightTrackingSample::insert($chunk);
            }

            return;
        }
        $this->kv->rPush($this->key($t->id).':samples', ...array_map(fn ($r) => json_encode(self::rowForStorage($r)), $rows));
    }

    public function latestPhase(FlightTracking $t): ?string
    {
        if (! $this->isLive($t)) {
            return FlightTrackingSample::where('tracking_id', $t->id)->whereNotNull('phase')->latest('id')->value('phase')
                ?? FlightTrackingEvent::where('tracking_id', $t->id)->whereNotNull('phase')->orderByDesc('seq')->value('phase');
        }
        foreach (array_reverse($this->kv->lRange($this->key($t->id).':samples', -50, -1)) as $json) {
            $phase = json_decode($json, true)['phase'] ?? null;
            if (is_string($phase)) {
                return $phase;
            }
        }
        $best = null;
        foreach ($this->kv->hGetAll($this->key($t->id).':events') as $json) {
            $e = json_decode($json, true);
            if (is_string($e['phase'] ?? null) && ($best === null || ($e['seq'] ?? -1) > ($best['seq'] ?? -1))) {
                $best = $e;
            }
        }

        return $best['phase'] ?? null;
    }

    // ---------------------------------------------------------------- reports

    public function findReport(string $id): ?FlightTrackingReport
    {
        $tracking = $this->kv->hGet(self::P.'report-owner', $id);
        if ($tracking !== null && ($json = $this->kv->hGet($this->key($tracking).':reports', $id)) !== null) {
            $r = new FlightTrackingReport;
            $r->setRawAttributes(json_decode($json, true), true);

            return $r;
        }

        return FlightTrackingReport::find($id);
    }

    public function saveReport(FlightTracking $t, FlightTrackingReport $r): void
    {
        if (! $this->isLive($t)) {
            $r->save();

            return;
        }
        $r->updateTimestamps();
        $this->kv->hSetMany($this->key($t->id).':reports', [$r->id => json_encode($r->getAttributes())]);
        $this->kv->hSetMany(self::P.'report-owner', [$r->id => (string) $t->id]);
        $r->syncOriginal();
    }

    // ---------------------------------------------------------------- end of the flight

    public function moveToDatabaseIfEnded(FlightTracking $t): void
    {
        if ($this->isLive($t) && ! in_array($t->status, FlightTracking::OPEN, true)) {
            $this->moveToDatabase($t->id);
        }
    }

    public function moveToDatabase(string $id): void
    {
        Cache::lock("simconnect:move:{$id}", 30)->block(10, function () use ($id) {
            $t = $this->findLive($id);
            if ($t === null) {
                return; // already moved
            }
            $events = array_map(fn ($j) => json_decode($j, true), array_values($this->kv->hGetAll($this->key($id).':events')));
            $samples = array_map(fn ($j) => json_decode($j, true), $this->kv->lRange($this->key($id).':samples', 0, -1));
            $reports = array_map(fn ($j) => json_decode($j, true), array_values($this->kv->hGetAll($this->key($id).':reports')));

            // A crash after the commit and before the cleanup leaves both copies: the database one wins.
            if (! FlightTracking::whereKey($id)->exists()) {
                DB::transaction(function () use ($t, $events, $samples, $reports) {
                    FlightTracking::query()->insert($t->getAttributes());
                    foreach (array_chunk($events, 200) as $chunk) {
                        FlightTrackingEvent::insertOrIgnore($chunk);
                    }
                    foreach (array_chunk($samples, 200) as $chunk) {
                        FlightTrackingSample::insert($chunk);
                    }
                    foreach ($reports as $report) {
                        FlightTrackingReport::query()->insertOrIgnore($report);
                    }
                });
            }

            $this->kv->hDel(self::P.'event-owner', ...array_map(fn ($e) => (string) $e['id'], $events));
            $this->kv->hDel(self::P.'report-owner', ...array_map(fn ($r) => (string) $r['id'], $reports));
            $this->kv->del($this->key($id), $this->key($id).':events', $this->key($id).':samples', $this->key($id).':reports');
            $this->kv->sRem(self::P.'trackings', $id);
            $this->kv->sRem(self::P."user:{$t->user_id}:trackings", $id);
            if ($t->device_id !== null) {
                $this->kv->sRem(self::P."device:{$t->device_id}:trackings", $id);
            }
        });
    }

    // ---------------------------------------------------------------- helpers

    private function key(string $id): string
    {
        return self::P."tracking:{$id}";
    }

    private function index(FlightTracking $t): void
    {
        $this->kv->sAdd(self::P.'trackings', $t->id);
        $this->kv->sAdd(self::P."user:{$t->user_id}:trackings", $t->id);
        if ($t->device_id !== null) {
            $this->kv->sAdd(self::P."device:{$t->device_id}:trackings", $t->id);
        }
    }

    /** @param  list<string>  $ids */
    private function latestOpen(array $ids): ?FlightTracking
    {
        $open = array_filter(array_map(fn ($id) => $this->findLive($id), $ids), fn (?FlightTracking $t) => $t !== null && $t->isOpen());
        usort($open, fn (FlightTracking $a, FlightTracking $b) => strcmp((string) $b->getRawOriginal('requested_at'), (string) $a->getRawOriginal('requested_at')));

        return $open[0] ?? null;
    }

    /**
     * Column values as Redis keeps them: strings; true/false as 1/0; nulls left out (a missing field is null).
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, string>
     */
    private static function encode(array $attributes): array
    {
        $out = [];
        foreach ($attributes as $k => $v) {
            if ($v === null) {
                continue;
            }
            $out[$k] = is_bool($v) ? ($v ? '1' : '0') : (string) $v;
        }

        return $out;
    }

    /** Dates as the database expects them, so the row can be inserted as it is when the flight ends. */
    private static function rowForStorage(array $row): array
    {
        foreach ($row as $k => $v) {
            if ($v instanceof \DateTimeInterface) {
                $row[$k] = $v->format('Y-m-d H:i:s');
            }
        }

        return $row;
    }
}
