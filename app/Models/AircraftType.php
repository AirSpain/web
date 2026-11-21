<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int         $id
 * @property string      $manufacturer
 * @property string      $name
 * @property string|null $family
 * @property string      $icao_code
 * @property string|null $iata_code
 * @property string      $category          Categoría de aproximación: A-E
 * @property string      $wake_category     L | M | H | J
 * @property bool        $is_freighter
 * @property string      $equipmenmt
 * @property string      $transponder_type
 * @property string|null $pbn
 * @property string|null $extra
 * @property string      $engine_type
 * @property int         $engine_count
 * @property string|null $engine_models
 * @property int         $mtow_kg
 * @property int         $max_range_km
 * @property int         $cruise_speed_kts
 * @property string|null $cruise_mach
 * @property int         $service_ceiling_ft
 * @property int         $mzfw
 * @property int         $mlw
 * @property int|null    $oew
 * @property int|null    $typical_seats
 * @property int|null    $max_seats
 * @property int|null    $max_payload_kg
 * @property int|null    $fuel_capacity_l
 * @property string      $wingspan_m
 * @property string      $length_m
 * @property string      $height_m
 * @property int|null    $first_flight_year
 * @property bool        $is_active
 * @property float       $price
 *
 * @property-read string $full_name
 * @property-read int    $max_range_nm
 */
class AircraftType extends Model
{
    use HasFactory;

    // Categoría de aproximación (columna `category`)
    public const CATEGORY_A = 'A';
    public const CATEGORY_B = 'B';
    public const CATEGORY_C = 'C';
    public const CATEGORY_D = 'D';
    public const CATEGORY_E = 'E';

    // Categoría de estela (columna `wake_category`)
    public const WAKE_LIGHT = 'L';
    public const WAKE_MEDIUM = 'M';
    public const WAKE_HEAVY = 'H';
    public const WAKE_SUPER = 'J';

    public const ENGINE_TURBOFAN = 'turbofan';
    public const ENGINE_TURBOPROP = 'turboprop';

    /** Densidad aproximada del Jet A-1 en kg/l, para convertir litros a kg. */
    private const FUEL_DENSITY_KG_L = 0.8;

    private const KG_TO_LB = 2.20462;


    protected $fillable = [
        'manufacturer',
        'name',
        'family',
        'icao_code',
        'iata_code',
        'category',
        'wake_category',
        'is_freighter',
        'equipmenmt',
        'transponder_type',
        'pbn',
        'extra',
        'engine_type',
        'engine_count',
        'engine_models',
        'mtow_kg',
        'max_range_km',
        'cruise_speed_kts',
        'cruise_mach',
        'service_ceiling_ft',
        'mzfw',
        'mlw',
        'oew',
        'typical_seats',
        'max_seats',
        'max_payload_kg',
        'fuel_capacity_l',
        'wingspan_m',
        'length_m',
        'height_m',
        'first_flight_year',
        'is_active',
        'price',
    ];

    protected $casts = [
        'is_freighter' => 'boolean',
        'is_active' => 'boolean',
        'engine_count' => 'integer',
        'mtow_kg' => 'integer',
        'max_range_km' => 'integer',
        'cruise_speed_kts' => 'integer',
        'cruise_mach' => 'decimal:2',
        'service_ceiling_ft' => 'integer',
        'mzfw' => 'integer',
        'mlw' => 'integer',
        'oew' => 'integer',
        'typical_seats' => 'integer',
        'max_seats' => 'integer',
        'max_payload_kg' => 'integer',
        'fuel_capacity_l' => 'integer',
        'wingspan_m' => 'decimal:2',
        'length_m' => 'decimal:2',
        'height_m' => 'decimal:2',
        'first_flight_year' => 'integer',
        'price' => 'float',
    ];

    /* ---------- Normalización al guardar ---------- */

    protected function icaoCode(): Attribute
    {
        return Attribute::make(set: fn ($v) => strtoupper(trim((string) $v)));
    }

    protected function wakeCategory(): Attribute
    {
        return Attribute::make(set: fn ($v) => strtoupper(trim((string) $v)));
    }

    protected function category(): Attribute
    {
        return Attribute::make(set: fn ($v) => strtoupper(trim((string) $v)));
    }

    protected function transponderType(): Attribute
    {
        return Attribute::make(set: fn ($v) => strtoupper(trim((string) $v)));
    }

    /* ---------- Scopes ---------- */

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
        return $query->where('category', strtoupper($category));
    }

    /* ---------- Accessors ---------- */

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

    /* ---------- SimBrief ---------- */

    /**
     * Datos del avión para el parámetro `acdata` de SimBrief.
     * Los pesos van en miles de kg (usar junto con units=KGS).
     */
    public function toSimbriefAcdata(): array
    {
        $thousands = fn (?int $kg) => $kg ? round($kg * self::KG_TO_LB / 1000, 1) : null;

        return array_filter([
            'cat'         => $this->wake_category,
            'per'         => $this->category,
            'equip'       => $this->equipmenmt,
            'transponder' => $this->transponder_type,
            'pbn'         => $this->pbn,
            'extrarmk'    => $this->extra,
            'maxpax'      => $this->max_seats ? (string) $this->max_seats : null,
            'oew'         => $thousands($this->oew),
            'mzfw'        => $thousands($this->mzfw),
            'mtow'        => $thousands($this->mtow_kg),
            'mlw'         => $thousands($this->mlw),
            'maxfuel'     => $this->fuel_capacity_l
                ? round($this->fuel_capacity_l * self::FUEL_DENSITY_KG_L / 1000, 1)
                : null,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
