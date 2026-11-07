<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int id
 * @property float price
 * @property string name
 *
 */
class AircraftType extends Model
{
    use HasFactory;

    public const CATEGORY_REGIONAL = 'regional';
    public const CATEGORY_NARROWBODY = 'narrowbody';
    public const CATEGORY_WIDEBODY = 'widebody';

    public const ENGINE_TURBOFAN = 'turbofan';
    public const ENGINE_TURBOPROP = 'turboprop';

    protected $fillable = [
        'manufacturer',
        'name',
        'family',
        'icao_code',
        'iata_code',
        'category',
        'wake_category',
        'engine_type',
        'engine_count',
        'engine_models',
        'mtow_kg',
        'max_range_km',
        'cruise_speed_kts',
        'cruise_mach',
        'service_ceiling_ft',
        'typical_seats',
        'max_seats',
        'max_payload_kg',
        'fuel_capacity_l',
        'wingspan_m',
        'length_m',
        'height_m',
        'first_flight_year',
        'is_freighter',
        'is_active',
        'price'
    ];

    protected $casts = [
        'engine_count' => 'integer',
        'mtow_kg' => 'integer',
        'max_range_km' => 'integer',
        'cruise_speed_kts' => 'integer',
        'cruise_mach' => 'decimal:2',
        'service_ceiling_ft' => 'integer',
        'typical_seats' => 'integer',
        'max_seats' => 'integer',
        'max_payload_kg' => 'integer',
        'fuel_capacity_l' => 'integer',
        'wingspan_m' => 'decimal:2',
        'length_m' => 'decimal:2',
        'height_m' => 'decimal:2',
        'first_flight_year' => 'integer',
        'is_freighter' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFreighters(Builder $query): Builder
    {
        return $query->where('is_freighter', true);
    }

    public function scopePassenger(Builder $query): Builder
    {
        return $query->where('is_freighter', false);
    }

    public function scopeManufacturer(Builder $query, string $manufacturer): Builder
    {
        return $query->where('manufacturer', $manufacturer);
    }

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /** Nombre completo, p. ej. "Airbus A320neo". */
    public function getFullNameAttribute(): string
    {
        return "{$this->manufacturer} {$this->name}";
    }

    /** Alcance máximo en millas náuticas. */
    public function getMaxRangeNmAttribute(): int
    {
        return (int) round($this->max_range_km / 1.852);
    }
}
