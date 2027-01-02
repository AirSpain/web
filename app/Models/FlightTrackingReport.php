<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A final report as the listener sent it (kept before it is validated). The id comes from the listener.
 */
class FlightTrackingReport extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'tracking_id', 'report_seq', 'reason', 'answer', 'missing_rounds', 'missing_event_ids',
        'needs_review', 'payload', 'received_at', 'accepted_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'missing_event_ids' => 'array',
        'report_seq' => 'integer',
        'missing_rounds' => 'integer',
        'needs_review' => 'boolean',
        'received_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];
}
