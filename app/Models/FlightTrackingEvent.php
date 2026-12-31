<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A fact reported by the listener (takeoff, touchdown, pause...). The id comes from the listener.
 */
class FlightTrackingEvent extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'tracking_id', 'seq', 'type', 't', 'phase', 'data', 'snapshot', 'received_at'];

    protected $casts = [
        't' => 'datetime',
        'received_at' => 'datetime',
        'data' => 'array',
        'snapshot' => 'array',
    ];
}
