<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string      $icao           Clave primaria
 * @property string|null $iata
 * @property string      $name
 * @property string|null $city
 * @property int         $country_code   FK -> countries.code
 * @property float       $latitude
 * @property float       $longitude
 * @property int|null    $elevation_ft
 * @property string|null $image_url
 * @property bool        $is_hub
 *
 * @property-read Country $country
 */
class Airport extends Model
{
    /**
     * La tabla no tiene created_at / updated_at.
     */
    public $timestamps = false;

    protected $table = 'airports';

    /**
     * La clave primaria es el código ICAO (string, no autoincremental).
     */
    protected $primaryKey = 'icao';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'icao',
        'iata',
        'name',
        'city',
        'country_code',
        'latitude',
        'longitude',
        'elevation_ft',
        'image_url',
        'is_hub',
    ];

    protected $casts = [
        'country_code' => 'integer',
        'latitude'     => 'float',
        'longitude'    => 'float',
        'elevation_ft' => 'integer',
        'is_hub'       => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * airports.country_code -> countries.code
     * (la clave referenciada es "code", no "id").
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_code', 'code');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeHubs(Builder $query): Builder
    {
        return $query->where('is_hub', true);
    }

    public function scopeInCountry(Builder $query, int $countryCode): Builder
    {
        return $query->where('country_code', $countryCode);
    }

    /**
     * Busca por código ICAO o IATA (case-insensitive).
     */
    public function scopeByCode(Builder $query, string $code): Builder
    {
        $code = strtoupper(trim($code));

        return $query->where(function (Builder $q) use ($code) {
            $q->where('icao', $code)->orWhere('iata', $code);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Mutators
    |--------------------------------------------------------------------------
    */

    public function setIcaoAttribute(?string $value): void
    {
        $this->attributes['icao'] = $value !== null ? strtoupper($value) : null;
    }

    public function setIataAttribute(?string $value): void
    {
        $this->attributes['iata'] = $value !== null ? strtoupper($value) : null;
    }
}
