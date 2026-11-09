<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $number
 * @property int $airline_id
 * @property string $departure_icao
 * @property string $arrival_icao
 * @property int $distance
 * @property int $flight_time_minutes
 * @property bool $is_active
 *
 */
class Route extends Model
{
    protected $table = 'routes';

    protected $fillable = [
        'airline_id',
        'departure_icao',
        'arrival_icao',
        'number',
        'distance',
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
