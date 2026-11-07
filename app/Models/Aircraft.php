<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $name
 * @property string $registration
 * @property int $aircraft_type_id
 */
#[Fillable('registration', 'airline_id', 'aircraft_type_id', 'name')]
class Aircraft extends Model
{
    public function AircraftType() : BelongsTo {
        return $this->belongsTo(AircraftType::class);
    }

    public function airline() : BelongsTo {
        return $this->belongsTo(Airline::class);
    }
}
