<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable('registration', 'airline_id', 'aircraft_type_id', 'name')]
class Aircraft extends Model
{
    public function AircraftType() : BelongsTo {
        return $this->belongTo(AircraftType::class);
    }
}
