<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One flight followed by AirSpain ACARS. It copies what it needs from the Bid, which the web
 * deletes after 24 hours.
 *
 * @property string $id
 * @property int $user_id
 * @property int|null $device_id
 * @property string $status
 * @property string|null $fail_reason
 * @property string|null $flight_label
 * @property string $departure_icao
 * @property string $arrival_icao
 * @property int $sample_interval_s
 * @property Carbon $requested_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $ended_at
 * @property Carbon|null $last_data_at
 * @property bool $late_data
 * @property bool $needs_review
 */
class FlightTracking extends Model
{
    use HasUlids;

    public const REQUESTED = 'requested';

    public const ACTIVE = 'active';

    public const FINISH_REQUESTED = 'finish_requested';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const FAILED = 'failed';

    public const ABANDONED = 'abandoned';

    /** What the listener is told to follow. */
    public const OPEN = [self::REQUESTED, self::ACTIVE, self::FINISH_REQUESTED];

    protected $fillable = [
        'user_id', 'device_id', 'bid_id', 'flight_label', 'departure_icao', 'arrival_icao', 'airline_id',
        'aircraft_id', 'ofp_id', 'status', 'fail_reason', 'sample_interval_s', 'requested_at', 'accepted_at',
        'ended_at', 'last_data_at', 'late_data', 'needs_review',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'accepted_at' => 'datetime',
        'ended_at' => 'datetime',
        'last_data_at' => 'datetime',
        'late_data' => 'boolean',
        'user_id' => 'integer',
        'device_id' => 'integer',
        'bid_id' => 'integer',
        'airline_id' => 'integer',
        'aircraft_id' => 'integer',
        'sample_interval_s' => 'integer',
        'needs_review' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(SimDevice::class, 'device_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(FlightTrackingEvent::class, 'tracking_id');
    }

    public function samples(): HasMany
    {
        return $this->hasMany(FlightTrackingSample::class, 'tracking_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(FlightTrackingReport::class, 'tracking_id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /** The listener's view of this tracking (sync response). */
    public function toListener(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'flight' => [
                'label' => $this->flight_label,
                'departure' => $this->departure_icao,
                'arrival' => $this->arrival_icao,
            ],
            'sample_interval_s' => $this->sample_interval_s,
        ];
    }
}
