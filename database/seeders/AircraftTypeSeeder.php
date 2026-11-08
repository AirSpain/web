<?php

namespace Database\Seeders;

use App\Models\AircraftType;
use Illuminate\Database\Seeder;

/**
 * Tipos de aeronave habituales en aerolíneas comerciales.
 *
 * Los datos son valores de referencia aproximados (fabricante / fuentes públicas)
 * y pueden variar según la versión, motorización u operador.
 */
class AircraftTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->aircraft() as $data) {
            AircraftType::updateOrCreate(
                ['manufacturer' => $data['manufacturer'], 'name' => $data['name']],
                $data
            );
        }
    }

    /**
     * Orden de los argumentos de t():
     * fabricante, nombre, familia, ICAO, IATA, categoría, estela, nº motores, motores,
     * MTOW kg, alcance km, vel. crucero kts, mach, techo ft, asientos típicos, asientos máx.,
     * carga útil kg, combustible l, envergadura m, longitud m, altura m, año primer vuelo
     */
    private function aircraft(): array
    {
        $N = AircraftType::CATEGORY_NARROWBODY;
        $W = AircraftType::CATEGORY_WIDEBODY;
        $R = AircraftType::CATEGORY_REGIONAL;

        return [
            // ───────────── Airbus A320 family (ceo) ─────────────
            self::t('Airbus', 'A318-100', 'A320', 'A318', '318', $N, 'M', 2, 'CFM56-5B / PW6000', 68000, 5750, 447, 0.78, 39800, 107, 132, null, null, 34.10, 31.45, 12.56, 2002, false, AircraftType::ENGINE_TURBOFAN, 80000000.0),
            self::t('Airbus', 'A319-100', 'A320', 'A319', '319', $N, 'M', 2, 'CFM56-5B / V2500-A5', 75500, 6850, 447, 0.78, 39800, 134, 156, null, null, 34.10, 33.84, 11.76, 1995, false, AircraftType::ENGINE_TURBOFAN, 95000000.0),
            self::t('Airbus', 'A320-200', 'A320', 'A320', '320', $N, 'M', 2, 'CFM56-5B / V2500-A1', 78000, 6150, 447, 0.78, 39800, 150, 180, null, 24210, 34.10, 37.57, 11.76, 1987, false, AircraftType::ENGINE_TURBOFAN, 110000000.0),
            self::t('Airbus', 'A321-200', 'A320', 'A321', '321', $N, 'M', 2, 'CFM56-5B / V2500-A5', 93500, 5950, 447, 0.78, 39800, 185, 220, null, 23700, 34.10, 44.51, 11.76, 1993, false, AircraftType::ENGINE_TURBOFAN, 130000000.0),

            // ───────────── Airbus A320neo family ─────────────
            self::t('Airbus', 'A319neo', 'A320neo', 'A19N', '31N', $N, 'M', 2, 'CFM LEAP-1A / PW1100G-JM', 75500, 6850, 447, 0.78, 39800, 140, 160, null, null, 35.80, 33.84, 11.76, 2017, false, AircraftType::ENGINE_TURBOFAN, 110000000.0),
            self::t('Airbus', 'A320neo', 'A320neo', 'A20N', '32N', $N, 'M', 2, 'CFM LEAP-1A / PW1100G-JM', 79000, 6500, 447, 0.78, 39800, 165, 194, null, 26730, 35.80, 37.57, 11.76, 2014, false, AircraftType::ENGINE_TURBOFAN, 120000000.0),
            self::t('Airbus', 'A321neo', 'A320neo', 'A21N', '32Q', $N, 'M', 2, 'CFM LEAP-1A / PW1100G-JM', 97000, 7400, 447, 0.78, 39800, 200, 244, null, 32940, 35.80, 44.51, 11.76, 2016, false, AircraftType::ENGINE_TURBOFAN, 140000000.0),
            self::t('Airbus', 'A321XLR', 'A320neo', 'A21N', '32Y', $N, 'M', 2, 'CFM LEAP-1A / PW1100G-JM', 101000, 8700, 447, 0.78, 39800, 180, 220, null, null, 35.80, 44.51, 11.76, 2022, false, AircraftType::ENGINE_TURBOFAN, 160000000.0),

            // ───────────── Airbus A220 ─────────────
            self::t('Airbus', 'A220-100', 'A220', 'BCS1', '221', $N, 'M', 2, 'PW1500G', 60800, 6300, 447, 0.78, 41000, 108, 133, null, null, 35.10, 35.00, 11.50, 2013, false, AircraftType::ENGINE_TURBOFAN, 75000000.0),
            self::t('Airbus', 'A220-300', 'A220', 'BCS3', '223', $N, 'M', 2, 'PW1500G', 67585, 6300, 447, 0.78, 41000, 130, 160, null, null, 35.10, 38.70, 11.50, 2015, false, AircraftType::ENGINE_TURBOFAN, 90000000.0),

            // ───────────── Airbus A330 / A330neo ─────────────
            self::t('Airbus', 'A330-200', 'A330', 'A332', '332', $W, 'H', 2, 'CF6-80E1 / PW4000 / Trent 700', 242000, 13450, 470, 0.82, 41450, 253, 406, null, 139090, 60.30, 58.82, 17.39, 1997, false, AircraftType::ENGINE_TURBOFAN, 225000000.0),
            self::t('Airbus', 'A330-200F', 'A330', 'A332', '33X', $W, 'H', 2, 'CF6-80E1 / PW4000 / Trent 700', 233000, 7400, 470, 0.82, 41450, null, null, 70000, 139090, 60.30, 58.82, 17.39, 2009, true, AircraftType::ENGINE_TURBOFAN, 240000000.0),
            self::t('Airbus', 'A330-300', 'A330', 'A333', '333', $W, 'H', 2, 'CF6-80E1 / PW4000 / Trent 700', 242000, 11750, 470, 0.82, 41450, 277, 440, null, 97170, 60.30, 63.66, 16.83, 1992, false, AircraftType::ENGINE_TURBOFAN, 250000000.0),
            self::t('Airbus', 'A330-800neo', 'A330neo', 'A338', '338', $W, 'H', 2, 'Trent 7000', 251000, 13900, 470, 0.82, 41450, 257, 406, null, 139090, 64.00, 58.82, 17.39, 2018, false, AircraftType::ENGINE_TURBOFAN, 260000000.0),
            self::t('Airbus', 'A330-900neo', 'A330neo', 'A339', '339', $W, 'H', 2, 'Trent 7000', 251000, 12130, 470, 0.82, 41450, 287, 440, null, null, 64.00, 63.66, 16.79, 2017, false, AircraftType::ENGINE_TURBOFAN, 280000000.0),

            // ───────────── Airbus A340 ─────────────
            self::t('Airbus', 'A340-300', 'A340', 'A343', '343', $W, 'H', 4, 'CFM56-5C4', 276500, 13350, 470, 0.82, 41000, 295, 440, null, null, 60.30, 63.69, 16.83, 1991, false, AircraftType::ENGINE_TURBOFAN, 260000000.0),
            self::t('Airbus', 'A340-500', 'A340', 'A345', '345', $W, 'H', 4, 'Trent 553', 380000, 16670, 470, 0.82, 41000, 313, 375, null, 214810, 63.45, 67.93, 17.53, 2002, false, AircraftType::ENGINE_TURBOFAN, 300000000.0),
            self::t('Airbus', 'A340-600', 'A340', 'A346', '346', $W, 'H', 4, 'Trent 556', 380000, 13900, 470, 0.82, 41000, 380, 475, null, 195620, 63.45, 75.36, 17.93, 2001, false, AircraftType::ENGINE_TURBOFAN, 330000000.0),

            // ───────────── Airbus A350 ─────────────
            self::t('Airbus', 'A350-900', 'A350', 'A359', '359', $W, 'H', 2, 'Trent XWB-84', 283000, 15000, 488, 0.85, 43100, 315, 440, null, 138000, 64.75, 66.80, 17.05, 2013, false, AircraftType::ENGINE_TURBOFAN, 300000000.0),
            self::t('Airbus', 'A350-1000', 'A350', 'A35K', '351', $W, 'H', 2, 'Trent XWB-97', 322000, 15550, 488, 0.85, 43100, 350, 480, null, 158000, 64.75, 73.79, 17.08, 2016, false, AircraftType::ENGINE_TURBOFAN, 340000000.0),

            // ───────────── Airbus A380 ─────────────
            self::t('Airbus', 'A380-800', 'A380', 'A388', '388', $W, 'J', 4, 'Trent 900 / GP7200', 575000, 15200, 487, 0.85, 43000, 525, 853, null, 320000, 79.75, 72.72, 24.09, 2005, false, AircraftType::ENGINE_TURBOFAN, 445000000.0),

            // ───────────── Boeing 737 Next Generation ─────────────
            self::t('Boeing', '737-700', '737', 'B737', '73G', $N, 'M', 2, 'CFM56-7B', 70080, 6230, 453, 0.79, 41000, 126, 149, null, 26020, 35.79, 33.63, 12.55, 1997, false, AircraftType::ENGINE_TURBOFAN, 90000000.0),
            self::t('Boeing', '737-800', '737', 'B738', '738', $N, 'M', 2, 'CFM56-7B', 79016, 5765, 453, 0.79, 41000, 162, 189, null, 26020, 35.79, 39.47, 12.55, 1997, false, AircraftType::ENGINE_TURBOFAN, 105000000.0),
            self::t('Boeing', '737-900ER', '737', 'B739', '739', $N, 'M', 2, 'CFM56-7B', 85139, 6000, 453, 0.79, 41000, 177, 220, null, 26020, 35.79, 42.11, 12.55, 2006, false, AircraftType::ENGINE_TURBOFAN, 120000000.0),

            // ───────────── Boeing 737 MAX ─────────────
            self::t('Boeing', '737-8 MAX', '737 MAX', 'B38M', '7M8', $N, 'M', 2, 'CFM LEAP-1B', 82191, 6500, 453, 0.79, 41000, 162, 189, null, 25816, 35.92, 39.52, 12.30, 2016, false, AircraftType::ENGINE_TURBOFAN, 120000000.0),
            self::t('Boeing', '737-9 MAX', '737 MAX', 'B39M', '7M9', $N, 'M', 2, 'CFM LEAP-1B', 88300, 6570, 453, 0.79, 41000, 178, 220, null, 25816, 35.92, 42.16, 12.30, 2017, false, AircraftType::ENGINE_TURBOFAN, 130000000.0),
            self::t('Boeing', '737-10 MAX', '737 MAX', 'B3XM', null, $N, 'M', 2, 'CFM LEAP-1B', 89800, 6110, 453, 0.79, 41000, 188, 230, null, 25816, 35.92, 43.80, 12.30, 2023, false, AircraftType::ENGINE_TURBOFAN, 140000000.0),

            // ───────────── Boeing 747 ─────────────
            self::t('Boeing', '747-400', '747', 'B744', '744', $W, 'H', 4, 'CF6-80C2 / PW4056 / RB211-524', 396890, 13450, 490, 0.85, 45000, 416, 524, null, 216840, 64.44, 70.66, 19.41, 1988, false, AircraftType::ENGINE_TURBOFAN, 350000000.0),
            self::t('Boeing', '747-400F', '747', 'B744', '74Y', $W, 'H', 4, 'CF6-80C2 / PW4056 / RB211-524', 396890, 8230, 490, 0.85, 45000, null, null, 113000, 216840, 64.44, 70.66, 19.41, 1993, true, AircraftType::ENGINE_TURBOFAN, 360000000.0),
            self::t('Boeing', '747-8', '747', 'B748', '748', $W, 'H', 4, 'GEnx-2B67', 447700, 14815, 490, 0.85, 43100, 410, 605, null, 238610, 68.40, 76.25, 19.40, 2010, false, AircraftType::ENGINE_TURBOFAN, 390000000.0),
            self::t('Boeing', '747-8F', '747', 'B748', '74N', $W, 'H', 4, 'GEnx-2B67', 447700, 8130, 490, 0.85, 43100, null, null, 134200, 238610, 68.40, 76.25, 19.40, 2010, true, AircraftType::ENGINE_TURBOFAN, 410000000.0),

            // ───────────── Boeing 757 ─────────────
            self::t('Boeing', '757-200', '757', 'B752', '752', $N, 'M', 2, 'RB211-535 / PW2000', 115660, 7250, 458, 0.80, 42000, 200, 239, null, 43490, 38.05, 47.32, 13.56, 1982, false, AircraftType::ENGINE_TURBOFAN, 95000000.0),
            self::t('Boeing', '757-300', '757', 'B753', '753', $N, 'M', 2, 'RB211-535 / PW2000', 123600, 6420, 458, 0.80, 42000, 243, 295, null, 43400, 38.05, 54.47, 13.56, 1998, false, AircraftType::ENGINE_TURBOFAN, 110000000.0),

            // ───────────── Boeing 767 ─────────────
            self::t('Boeing', '767-300ER', '767', 'B763', '763', $W, 'H', 2, 'CF6-80C2 / PW4000 / RB211-524', 186880, 11070, 459, 0.80, 43100, 218, 351, null, 90770, 47.57, 54.94, 15.85, 1986, false, AircraftType::ENGINE_TURBOFAN, 180000000.0),
            self::t('Boeing', '767-300F', '767', 'B763', '76X', $W, 'H', 2, 'CF6-80C2 / PW4000', 186880, 6025, 459, 0.80, 43100, null, null, 52700, 90770, 47.57, 54.94, 15.85, 1995, true, AircraftType::ENGINE_TURBOFAN, 190000000.0),
            self::t('Boeing', '767-400ER', '767', 'B764', '764', $W, 'H', 2, 'CF6-80C2', 204100, 10415, 459, 0.80, 43100, 245, 409, null, 90770, 51.92, 61.37, 16.80, 1999, false, AircraftType::ENGINE_TURBOFAN, 210000000.0),

            // ───────────── Boeing 777 ─────────────
            self::t('Boeing', '777-200', '777', 'B772', '772', $W, 'H', 2, 'GE90 / PW4000 / Trent 800', 247200, 9700, 482, 0.84, 43100, 305, 440, null, 117348, 60.93, 63.73, 18.51, 1994, false, AircraftType::ENGINE_TURBOFAN, 260000000.0),
            self::t('Boeing', '777-200ER', '777', 'B772', '772', $W, 'H', 2, 'GE90-94B / PW4090 / Trent 895', 297550, 13080, 482, 0.84, 43100, 301, 440, null, 171170, 60.93, 63.73, 18.51, 1996, false, AircraftType::ENGINE_TURBOFAN, 320000000.0),
            self::t('Boeing', '777-200LR', '777', 'B77L', '77L', $W, 'H', 2, 'GE90-110B1L', 347450, 15843, 482, 0.84, 43100, 301, 440, null, 181280, 64.80, 63.73, 18.60, 2005, false, AircraftType::ENGINE_TURBOFAN, 340000000.0),
            self::t('Boeing', '777-300', '777', 'B773', '773', $W, 'H', 2, 'PW4090 / Trent 892', 299370, 11120, 482, 0.84, 43100, 368, 550, null, 171160, 60.93, 73.86, 18.51, 1997, false, AircraftType::ENGINE_TURBOFAN, 300000000.0),
            self::t('Boeing', '777-300ER', '777', 'B77W', '77W', $W, 'H', 2, 'GE90-115B', 351534, 13650, 482, 0.84, 43100, 365, 550, null, 181280, 64.80, 73.86, 18.60, 2003, false, AircraftType::ENGINE_TURBOFAN, 350000000.0),
            self::t('Boeing', '777F', '777', 'B77L', '77F', $W, 'H', 2, 'GE90-110B1L', 347815, 9070, 482, 0.84, 43100, null, null, 102010, 181283, 64.80, 63.73, 18.60, 2008, true, AircraftType::ENGINE_TURBOFAN, 330000000.0),

            // ───────────── Boeing 787 ─────────────
            self::t('Boeing', '787-8', '787', 'B788', '788', $W, 'H', 2, 'GEnx-1B / Trent 1000', 227930, 13530, 487, 0.85, 43100, 242, 359, null, 126372, 60.12, 56.72, 16.92, 2009, false, AircraftType::ENGINE_TURBOFAN, 220000000.0),
            self::t('Boeing', '787-9', '787', 'B789', '789', $W, 'H', 2, 'GEnx-1B / Trent 1000', 254011, 14010, 487, 0.85, 43100, 290, 406, null, 126206, 60.12, 62.81, 17.02, 2013, false, AircraftType::ENGINE_TURBOFAN, 260000000.0),
            self::t('Boeing', '787-10', '787', 'B78X', '781', $W, 'H', 2, 'GEnx-1B / Trent 1000', 254011, 11910, 487, 0.85, 43100, 330, 440, null, 126206, 60.12, 68.28, 17.02, 2017, false, AircraftType::ENGINE_TURBOFAN, 300000000.0),

            // ───────────── Regionales ─────────────
            self::t('Embraer', 'E175', 'E-Jet', 'E75L', 'E75', $R, 'M', 2, 'GE CF34-8E', 40370, 3704, 447, 0.78, 41000, 78, 88, null, null, 26.00, 31.68, 9.86, 2003, false, AircraftType::ENGINE_TURBOFAN, 60000000.0),
            self::t('Embraer', 'E190', 'E-Jet', 'E190', 'E90', $R, 'M', 2, 'GE CF34-10E', 51800, 4537, 447, 0.78, 41000, 100, 114, null, null, 28.72, 36.24, 10.28, 2004, false, AircraftType::ENGINE_TURBOFAN, 75000000.0),
            self::t('Embraer', 'E195-E2', 'E-Jet E2', 'E295', '295', $R, 'M', 2, 'PW1900G', 61500, 4815, 447, 0.78, 41000, 120, 146, null, null, 35.12, 41.50, 10.90, 2017, false, AircraftType::ENGINE_TURBOFAN, 85000000.0),
            self::t('Bombardier', 'CRJ-900', 'CRJ', 'CRJ9', 'CR9', $R, 'M', 2, 'GE CF34-8C5', 38330, 2876, 447, 0.78, 41000, 76, 90, null, null, 24.85, 36.40, 7.50, 2001, false, AircraftType::ENGINE_TURBOFAN, 45000000.0),
            self::t('ATR', 'ATR 72-600', 'ATR 72', 'AT76', 'AT7', $R, 'M', 2, 'PW127M', 23000, 1528, 275, null, 25000, 70, 78, null, 5000, 27.05, 27.17, 7.65, 1988, false, AircraftType::ENGINE_TURBOPROP, 22000000.0),
            self::t('De Havilland', 'Dash 8-400', 'Dash 8', 'DH8D', 'DH4', $R, 'M', 2, 'PW150A', 30481, 2040, 360, null, 27000, 78, 90, null, null, 28.42, 32.83, 8.35, 1998, false, AircraftType::ENGINE_TURBOPROP, 30000000.0),
        ];
    }

    private static function t(
        string $manufacturer,
        string $name,
        string $family,
        string $icao,
        ?string $iata,
        string $category,
        string $wake,
        int $engineCount,
        string $engineModels,
        int $mtow,
        int $rangeKm,
        int $cruiseKts,
        ?float $mach,
        int $ceilingFt,
        ?int $typicalSeats,
        ?int $maxSeats,
        ?int $payloadKg,
        ?int $fuelL,
        float $wingspan,
        float $length,
        float $height,
        ?int $firstFlight,
        bool $freighter = false,
        string $engineType = AircraftType::ENGINE_TURBOFAN,
        float $price = 0.0
    ): array {
        return [
            'manufacturer' => $manufacturer,
            'name' => $name,
            'family' => $family,
            'icao_code' => $icao,
            'iata_code' => $iata,
            'category' => $category,
            'wake_category' => $wake,
            'engine_type' => $engineType,
            'engine_count' => $engineCount,
            'engine_models' => $engineModels,
            'mtow_kg' => $mtow,
            'max_range_km' => $rangeKm,
            'cruise_speed_kts' => $cruiseKts,
            'cruise_mach' => $mach,
            'service_ceiling_ft' => $ceilingFt,
            'typical_seats' => $typicalSeats,
            'max_seats' => $maxSeats,
            'max_payload_kg' => $payloadKg,
            'fuel_capacity_l' => $fuelL,
            'wingspan_m' => $wingspan,
            'length_m' => $length,
            'height_m' => $height,
            'first_flight_year' => $firstFlight,
            'is_freighter' => $freighter,
            'is_active' => true,
            'price' => $price,
        ];
    }
}
