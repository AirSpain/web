<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Route extends Model
{
    protected $table = 'routes';

    protected $fillable = [
        'airline_id',
        'departure_icao',
        'arrival_icao',
        'name',
        'distance_km',
        'flight_time_minutes',
        'is_active',
    ];

    protected $casts = [
        'distance_km' => 'integer',
        'flight_time_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    public function departureAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_icao', 'icao');
    }

    public function arrivalAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arrival_icao', 'icao');
    }
}
