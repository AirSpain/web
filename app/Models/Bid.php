<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['departure_icao', 'arrival_icao'])]
class Bid extends Model
{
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
}
