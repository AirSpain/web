<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property float $money
 * @property string $callsign
 * @property bool $is_charter
 */
#[Fillable('name', 'description', 'callsign', 'money', 'is_charter')]
class Airline extends Model
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $casts = [
        'money' => 'float',
        'is_charter' => 'boolean',
    ];

    public function users() : BelongsToMany {
        return $this->belongsToMany(User::class)->withPivot('location');
    }

    public function aircrafts() : HasMany {
        return $this->hasMany(Aircraft::class);
    }

    public function routes(): HasMany
    {
        return $this->hasMany(Route::class);
    }
}
