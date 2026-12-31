<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlightTrackingSample extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['tracking_id', 'seq', 't', 'lat', 'lon', 'alt_msl_ft', 'gs_kt', 'vs_fpm', 'on_ground', 'phase', 'payload'];

    protected $casts = [
        't' => 'datetime',
        'on_ground' => 'boolean',
        'payload' => 'array',
    ];
}
