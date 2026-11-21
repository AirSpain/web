<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['departure_icao', 'arrival_icao', 'user_id', 'airline_id', 'route_callsign', 'aircraft_id', 'ofp_id'])]
class Bid extends Model
{


    protected $fillable = [
        'user_id',
        'departure_icao',
        'arrival_icao',
        'airline_id',
        'route_callsign',
        'aircraft_id',
        'ofp_id'
    ];

    public function departure(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_icao', 'icao');
    }

    public function arrival(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arrival_icao', 'icao');
    }

    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }
    public function airline(): BelongsTo {
        return $this->belongsTo(Airline::class);
    }

    public function aircraft() : BelongsTo {
        return $this->belongsTo(Aircraft::class, 'aircraft_id', 'id');
    }
}
