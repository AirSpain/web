<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Scabarcas\LaravelPermissionsRedis\Traits\HasRedisPermissions;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'surname', 'email', 'password', 'pilot_number', 'country_code', 'id_vatsim', 'id_simbrief', 'id_ivao', 'nearest_icao'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    /** @use HasApiTokens */
    use HasFactory, Notifiable, HasApiTokens, HasRedisPermissions;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected function pilotNumber(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value !== null ? sprintf('%03d', $value) : null,
        );
    }
    public function country() : BelongsTo {
        return $this->belongsTo(Country::class, 'country_code', 'code');
    }

    public function airport() : BelongsTo {
        return $this->belongsTo(Airport::class, 'icao', 'nearest_icao');
    }

    public function airlines() : BelongsToMany {
        return $this->belongsToMany(Airline::class)->withPivot('location');
    }
}
