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
 * @property string callsign
 */
#[Fillable('name', 'description', 'callsign', 'money', 'currency')]
class Airline extends Model
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public function users() : BelongsToMany {
        return $this->belongsToMany(User::class);
    }

    public function aircrafts() : HasMany {
        return $this->hasMany(Aircraft::class);
    }
}
