<?php

namespace Database\Seeders;

use App\Models\AircraftType;
use Illuminate\Database\Seeder;

/**
 * Tipos de aeronave habituales en aerolíneas comerciales.
 *
 * Los datos son valores de referencia aproximados (fabricante / fuentes públicas)
 * y pueden variar según la versión, motorización u operador.
 *
 * Notas sobre los campos:
 *  - category: categoría de aproximación OACI por Vref (A < 91 kt, B 91-120, C 121-140, D 141-165, E 166-210).
 *  - equipmenmt / transponder_type / pbn / extra: valores típicos para el plan de vuelo OACI
 *    (casillas 10a, 10b, 18 PBN/ y 18 resto), agrupados en perfiles de equipamiento (ver PROFILES).
 *    El `pbn` se guarda con el prefijo "PBN/", tal como lo espera SimBrief.
 *  - mtow_kg, mzfw, mlw: en kg (enteros).
 */
class AircraftTypeSeeder extends Seeder
{
    /**
     * Perfiles de equipamiento reutilizables.
     */
    private const PROFILES = [
        // Narrowbody de generación anterior (A320ceo, 737NG, 757)
        'nb_old' => [
            'equipment' => 'SDE3FGHIRWY',
            'transponder_type' => 'S',
            'pbn' => 'PBN/A1B1C1D1O1S2',
            'extra' => null,
        ],
        // Narrowbody moderno con datalink (neo, MAX, A220, E2)
        'nb_new' => [
            'equipment' => 'SDE2E3FGHIJ1J4RWY',
            'transponder_type' => 'L',
            'pbn' => 'PBN/A1B1C1D1O1S2T1',
            'extra' => 'DAT/V',
        ],
        // Jet regional
        'rj' => [
            'equipment' => 'SDFGRWY',
            'transponder_type' => 'S',
            'pbn' => 'PBN/B1C1D1O1S1',
            'extra' => null,
        ],
        // Turbohélice regional (sin RVSM)
        'tp' => [
            'equipment' => 'SDFGRY',
            'transponder_type' => 'S',
            'pbn' => 'PBN/B2C2D2O2S1',
            'extra' => null,
        ],
        // Widebody de generación anterior (A330ceo, A340, 747-400, 767, 777 clásico)
        'wb_old' => [
            'equipment' => 'SDE3FGHIJ4J5M1RWXY',
            'transponder_type' => 'S',
            'pbn' => 'PBN/A1B1C1D1L1O1S2',
            'extra' => 'DAT/SV',
        ],
        // Widebody moderno (A350, A380, 787, 777-300ER/F, 747-8, A330neo)
        'wb_new' => [
            'equipment' => 'SDE2E3FGHIJ1J4J5M1RWXY',
            'transponder_type' => 'L',
            'pbn' => 'PBN/A1B1C1D1L1O1S2T1',
            'extra' => 'DAT/SV',
        ],
    ];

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
     * fabricante, nombre, familia, ICAO, IATA, categoría de aproximación (A-E), estela, nº motores, motores,
     * MTOW kg, alcance km, vel. crucero kts, mach, techo ft, asientos típicos, asientos máx.,
     * carga útil kg, combustible l, envergadura m, longitud m, altura m, año primer vuelo,
     * MZFW kg, MLW kg, perfil de equipamiento, carguero, tipo de motor, precio
     */
    private function aircraft(): array
    {
        $B = 'B';
        $C = 'C';
        $D = 'D';

        return [
            // ───────────── Airbus A320 family (ceo) ─────────────
            self::t('Airbus', 'A318-100', 'A320', 'A318', '318', $C, 'M', 2, 'CFM56-5B / PW6000', 68000, 5750, 447, 0.78, 39800, 107, 132, null, null, 34.10, 31.45, 12.56, 2002, 54000, 57500, 'nb_old', false, AircraftType::ENGINE_TURBOFAN, 80000000.0),
            self::t('Airbus', 'A319-100', 'A320', 'A319', '319', $C, 'M', 2, 'CFM56-5B / V2500-A5', 75500, 6850, 447, 0.78, 39800, 134, 156, null, null, 34.10, 33.84, 11.76, 1995, 58500, 62500, 'nb_old', false, AircraftType::ENGINE_TURBOFAN, 95000000.0),
            self::t('Airbus', 'A320-200', 'A320', 'A320', '320', $C, 'M', 2, 'CFM56-5B / V2500-A1', 78000, 6150, 447, 0.78, 39800, 150, 180, null, 24210, 34.10, 37.57, 11.76, 1987, 62500, 66000, 'nb_old', false, AircraftType::ENGINE_TURBOFAN, 110000000.0),
            self::t('Airbus', 'A321-200', 'A320', 'A321', '321', $C, 'M', 2, 'CFM56-5B / V2500-A5', 93500, 5950, 447, 0.78, 39800, 185, 220, null, 23700, 34.10, 44.51, 11.76, 1993, 73800, 77800, 'nb_old', false, AircraftType::ENGINE_TURBOFAN, 130000000.0),

            // ───────────── Airbus A320neo family ─────────────
            self::t('Airbus', 'A319neo', 'A320neo', 'A19N', '31N', $C, 'M', 2, 'CFM LEAP-1A / PW1100G-JM', 75500, 6850, 447, 0.78, 39800, 140, 160, null, null, 35.80, 33.84, 11.76, 2017, 58500, 63000, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 110000000.0),
            self::t('Airbus', 'A320neo', 'A320neo', 'A20N', '32N', $C, 'M', 2, 'CFM LEAP-1A / PW1100G-JM', 79000, 6500, 447, 0.78, 39800, 165, 194, null, 26730, 35.80, 37.57, 11.76, 2014, 64300, 67400, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 120000000.0),
            self::t('Airbus', 'A321neo', 'A320neo', 'A21N', '32Q', $C, 'M', 2, 'CFM LEAP-1A / PW1100G-JM', 97000, 7400, 447, 0.78, 39800, 200, 244, null, 32940, 35.80, 44.51, 11.76, 2016, 75600, 79200, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 140000000.0),
            self::t('Airbus', 'A321XLR', 'A320neo', 'A21N', '32Y', $C, 'M', 2, 'CFM LEAP-1A / PW1100G-JM', 101000, 8700, 447, 0.78, 39800, 180, 220, null, null, 35.80, 44.51, 11.76, 2022, 75600, 79200, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 160000000.0),

            // ───────────── Airbus A220 ─────────────
            self::t('Airbus', 'A220-100', 'A220', 'BCS1', '221', $C, 'M', 2, 'PW1500G', 60800, 6300, 447, 0.78, 41000, 108, 133, null, null, 35.10, 35.00, 11.50, 2013, 48600, 51800, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 75000000.0),
            self::t('Airbus', 'A220-300', 'A220', 'BCS3', '223', $C, 'M', 2, 'PW1500G', 67585, 6300, 447, 0.78, 41000, 130, 160, null, null, 35.10, 38.70, 11.50, 2015, 55800, 58740, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 90000000.0),

            // ───────────── Airbus A330 / A330neo ─────────────
            self::t('Airbus', 'A330-200', 'A330', 'A332', '332', $C, 'H', 2, 'CF6-80E1 / PW4000 / Trent 700', 242000, 13450, 470, 0.82, 41450, 253, 406, null, 139090, 60.30, 58.82, 17.39, 1997, 175000, 182000, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 225000000.0),
            self::t('Airbus', 'A330-200F', 'A330', 'A332', '33X', $C, 'H', 2, 'CF6-80E1 / PW4000 / Trent 700', 233000, 7400, 470, 0.82, 41450, null, null, 70000, 139090, 60.30, 58.82, 17.39, 2009, 187000, 187000, 'wb_old', true, AircraftType::ENGINE_TURBOFAN, 240000000.0),
            self::t('Airbus', 'A330-300', 'A330', 'A333', '333', $C, 'H', 2, 'CF6-80E1 / PW4000 / Trent 700', 242000, 11750, 470, 0.82, 41450, 277, 440, null, 97170, 60.30, 63.66, 16.83, 1992, 175000, 187000, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 250000000.0),
            self::t('Airbus', 'A330-800neo', 'A330neo', 'A338', '338', $C, 'H', 2, 'Trent 7000', 251000, 13900, 470, 0.82, 41450, 257, 406, null, 139090, 64.00, 58.82, 17.39, 2018, 180000, 191000, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 260000000.0),
            self::t('Airbus', 'A330-900neo', 'A330neo', 'A339', '339', $C, 'H', 2, 'Trent 7000', 251000, 12130, 470, 0.82, 41450, 287, 440, null, null, 64.00, 63.66, 16.79, 2017, 186000, 191000, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 280000000.0),

            // ───────────── Airbus A340 ─────────────
            self::t('Airbus', 'A340-300', 'A340', 'A343', '343', $C, 'H', 4, 'CFM56-5C4', 276500, 13350, 470, 0.82, 41000, 295, 440, null, null, 60.30, 63.69, 16.83, 1991, 178000, 190000, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 260000000.0),
            self::t('Airbus', 'A340-500', 'A340', 'A345', '345', $D, 'H', 4, 'Trent 553', 380000, 16670, 470, 0.82, 41000, 313, 375, null, 214810, 63.45, 67.93, 17.53, 2002, 228000, 246000, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 300000000.0),
            self::t('Airbus', 'A340-600', 'A340', 'A346', '346', $D, 'H', 4, 'Trent 556', 380000, 13900, 470, 0.82, 41000, 380, 475, null, 195620, 63.45, 75.36, 17.93, 2001, 240000, 254000, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 330000000.0),

            // ───────────── Airbus A350 ─────────────
            self::t('Airbus', 'A350-900', 'A350', 'A359', '359', $C, 'H', 2, 'Trent XWB-84', 283000, 15000, 488, 0.85, 43100, 315, 440, null, 138000, 64.75, 66.80, 17.05, 2013, 207000, 207000, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 300000000.0),
            self::t('Airbus', 'A350-1000', 'A350', 'A35K', '351', $D, 'H', 2, 'Trent XWB-97', 322000, 15550, 488, 0.85, 43100, 350, 480, null, 158000, 64.75, 73.79, 17.08, 2016, 233000, 236000, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 340000000.0),

            // ───────────── Airbus A380 ─────────────
            self::t('Airbus', 'A380-800', 'A380', 'A388', '388', $D, 'J', 4, 'Trent 900 / GP7200', 575000, 15200, 487, 0.85, 43000, 525, 853, null, 320000, 79.75, 72.72, 24.09, 2005, 373000, 391000, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 445000000.0),

            // ───────────── Boeing 737 Next Generation ─────────────
            self::t('Boeing', '737-700', '737', 'B737', '73G', $C, 'M', 2, 'CFM56-7B', 70080, 6230, 453, 0.79, 41000, 126, 149, null, 26020, 35.79, 33.63, 12.55, 1997, 54700, 58060, 'nb_old', false, AircraftType::ENGINE_TURBOFAN, 90000000.0),
            self::t('Boeing', '737-800', '737', 'B738', '738', $C, 'M', 2, 'CFM56-7B', 79016, 5765, 453, 0.79, 41000, 162, 189, null, 26020, 35.79, 39.47, 12.55, 1997, 62730, 65320, 'nb_old', false, AircraftType::ENGINE_TURBOFAN, 105000000.0),
            self::t('Boeing', '737-900ER', '737', 'B739', '739', $D, 'M', 2, 'CFM56-7B', 85139, 6000, 453, 0.79, 41000, 177, 220, null, 26020, 35.79, 42.11, 12.55, 2006, 63600, 66360, 'nb_old', false, AircraftType::ENGINE_TURBOFAN, 120000000.0),

            // ───────────── Boeing 737 MAX ─────────────
            self::t('Boeing', '737-8 MAX', '737 MAX', 'B38M', '7M8', $C, 'M', 2, 'CFM LEAP-1B', 82191, 6500, 453, 0.79, 41000, 162, 189, null, 25816, 35.92, 39.52, 12.30, 2016, 65950, 69310, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 120000000.0),
            self::t('Boeing', '737-9 MAX', '737 MAX', 'B39M', '7M9', $D, 'M', 2, 'CFM LEAP-1B', 88300, 6570, 453, 0.79, 41000, 178, 220, null, 25816, 35.92, 42.16, 12.30, 2017, 70990, 73030, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 130000000.0),
            self::t('Boeing', '737-10 MAX', '737 MAX', 'B3XM', null, $D, 'M', 2, 'CFM LEAP-1B', 89800, 6110, 453, 0.79, 41000, 188, 230, null, 25816, 35.92, 43.80, 12.30, 2023, 72300, 76200, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 140000000.0),

            // ───────────── Boeing 747 ─────────────
            self::t('Boeing', '747-400', '747', 'B744', '744', $D, 'H', 4, 'CF6-80C2 / PW4056 / RB211-524', 396890, 13450, 490, 0.85, 45000, 416, 524, null, 216840, 64.44, 70.66, 19.41, 1988, 246070, 285760, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 350000000.0),
            self::t('Boeing', '747-400F', '747', 'B744', '74Y', $D, 'H', 4, 'CF6-80C2 / PW4056 / RB211-524', 396890, 8230, 490, 0.85, 45000, null, null, 113000, 216840, 64.44, 70.66, 19.41, 1993, 267000, 302100, 'wb_old', true, AircraftType::ENGINE_TURBOFAN, 360000000.0),
            self::t('Boeing', '747-8', '747', 'B748', '748', $D, 'H', 4, 'GEnx-2B67', 447700, 14815, 490, 0.85, 43100, 410, 605, null, 238610, 68.40, 76.25, 19.40, 2010, 291200, 312070, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 390000000.0),
            self::t('Boeing', '747-8F', '747', 'B748', '74N', $D, 'H', 4, 'GEnx-2B67', 447700, 8130, 490, 0.85, 43100, null, null, 134200, 238610, 68.40, 76.25, 19.40, 2010, 309000, 312000, 'wb_new', true, AircraftType::ENGINE_TURBOFAN, 410000000.0),

            // ───────────── Boeing 757 ─────────────
            self::t('Boeing', '757-200', '757', 'B752', '752', $C, 'M', 2, 'RB211-535 / PW2000', 115660, 7250, 458, 0.80, 42000, 200, 239, null, 43490, 38.05, 47.32, 13.56, 1982, 83460, 95250, 'nb_old', false, AircraftType::ENGINE_TURBOFAN, 95000000.0),
            self::t('Boeing', '757-300', '757', 'B753', '753', $D, 'M', 2, 'RB211-535 / PW2000', 123600, 6420, 458, 0.80, 42000, 243, 295, null, 43400, 38.05, 54.47, 13.56, 1998, 95300, 101600, 'nb_old', false, AircraftType::ENGINE_TURBOFAN, 110000000.0),

            // ───────────── Boeing 767 ─────────────
            self::t('Boeing', '767-300ER', '767', 'B763', '763', $D, 'H', 2, 'CF6-80C2 / PW4000 / RB211-524', 186880, 11070, 459, 0.80, 43100, 218, 351, null, 90770, 47.57, 54.94, 15.85, 1986, 133800, 145150, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 180000000.0),
            self::t('Boeing', '767-300F', '767', 'B763', '76X', $D, 'H', 2, 'CF6-80C2 / PW4000', 186880, 6025, 459, 0.80, 43100, null, null, 52700, 90770, 47.57, 54.94, 15.85, 1995, 140000, 147400, 'wb_old', true, AircraftType::ENGINE_TURBOFAN, 190000000.0),
            self::t('Boeing', '767-400ER', '767', 'B764', '764', $D, 'H', 2, 'CF6-80C2', 204100, 10415, 459, 0.80, 43100, 245, 409, null, 90770, 51.92, 61.37, 16.80, 1999, 143500, 158760, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 210000000.0),

            // ───────────── Boeing 777 ─────────────
            self::t('Boeing', '777-200', '777', 'B772', '772', $C, 'H', 2, 'GE90 / PW4000 / Trent 800', 247200, 9700, 482, 0.84, 43100, 305, 440, null, 117348, 60.93, 63.73, 18.51, 1994, 172400, 201800, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 260000000.0),
            self::t('Boeing', '777-200ER', '777', 'B772', '772', $C, 'H', 2, 'GE90-94B / PW4090 / Trent 895', 297550, 13080, 482, 0.84, 43100, 301, 440, null, 171170, 60.93, 63.73, 18.51, 1996, 195030, 213180, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 320000000.0),
            self::t('Boeing', '777-200LR', '777', 'B77L', '77L', $D, 'H', 2, 'GE90-110B1L', 347450, 15843, 482, 0.84, 43100, 301, 440, null, 181280, 64.80, 63.73, 18.60, 2005, 209110, 223170, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 340000000.0),
            self::t('Boeing', '777-300', '777', 'B773', '773', $D, 'H', 2, 'PW4090 / Trent 892', 299370, 11120, 482, 0.84, 43100, 368, 550, null, 171160, 60.93, 73.86, 18.51, 1997, 220500, 237700, 'wb_old', false, AircraftType::ENGINE_TURBOFAN, 300000000.0),
            self::t('Boeing', '777-300ER', '777', 'B77W', '77W', $D, 'H', 2, 'GE90-115B', 351534, 13650, 482, 0.84, 43100, 365, 550, null, 181280, 64.80, 73.86, 18.60, 2003, 237680, 251290, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 350000000.0),
            self::t('Boeing', '777F', '777', 'B77L', '77F', $D, 'H', 2, 'GE90-110B1L', 347815, 9070, 482, 0.84, 43100, null, null, 102010, 181283, 64.80, 63.73, 18.60, 2008, 248110, 260820, 'wb_new', true, AircraftType::ENGINE_TURBOFAN, 330000000.0),

            // ───────────── Boeing 787 ─────────────
            self::t('Boeing', '787-8', '787', 'B788', '788', $C, 'H', 2, 'GEnx-1B / Trent 1000', 227930, 13530, 487, 0.85, 43100, 242, 359, null, 126372, 60.12, 56.72, 16.92, 2009, 161030, 172370, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 220000000.0),
            self::t('Boeing', '787-9', '787', 'B789', '789', $C, 'H', 2, 'GEnx-1B / Trent 1000', 254011, 14010, 487, 0.85, 43100, 290, 406, null, 126206, 60.12, 62.81, 17.02, 2013, 181440, 192780, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 260000000.0),
            self::t('Boeing', '787-10', '787', 'B78X', '781', $C, 'H', 2, 'GEnx-1B / Trent 1000', 254011, 11910, 487, 0.85, 43100, 330, 440, null, 126206, 60.12, 68.28, 17.02, 2017, 192780, 201850, 'wb_new', false, AircraftType::ENGINE_TURBOFAN, 300000000.0),

            // ───────────── Regionales ─────────────
            self::t('Embraer', 'E175', 'E-Jet', 'E75L', 'E75', $C, 'M', 2, 'GE CF34-8E', 40370, 3704, 447, 0.78, 41000, 78, 88, null, null, 26.00, 31.68, 9.86, 2003, 33000, 35100, 'rj', false, AircraftType::ENGINE_TURBOFAN, 60000000.0),
            self::t('Embraer', 'E190', 'E-Jet', 'E190', 'E90', $C, 'M', 2, 'GE CF34-10E', 51800, 4537, 447, 0.78, 41000, 100, 114, null, null, 28.72, 36.24, 10.28, 2004, 41500, 44000, 'rj', false, AircraftType::ENGINE_TURBOFAN, 75000000.0),
            self::t('Embraer', 'E195-E2', 'E-Jet E2', 'E295', '295', $C, 'M', 2, 'PW1900G', 61500, 4815, 447, 0.78, 41000, 120, 146, null, null, 35.12, 41.50, 10.90, 2017, 50500, 52900, 'nb_new', false, AircraftType::ENGINE_TURBOFAN, 85000000.0),
            self::t('Bombardier', 'CRJ-900', 'CRJ', 'CRJ9', 'CR9', $C, 'M', 2, 'GE CF34-8C5', 38330, 2876, 447, 0.78, 41000, 76, 90, null, null, 24.85, 36.40, 7.50, 2001, 32700, 34200, 'rj', false, AircraftType::ENGINE_TURBOFAN, 45000000.0),
            self::t('ATR', 'ATR 72-600', 'ATR 72', 'AT76', 'AT7', $B, 'M', 2, 'PW127M', 23000, 1528, 275, null, 25000, 70, 78, null, 5000, 27.05, 27.17, 7.65, 1988, 20800, 22350, 'tp', false, AircraftType::ENGINE_TURBOPROP, 22000000.0),
            self::t('De Havilland', 'Dash 8-400', 'Dash 8', 'DH8D', 'DH4', $B, 'M', 2, 'PW150A', 30481, 2040, 360, null, 27000, 78, 90, null, null, 28.42, 32.83, 8.35, 1998, 25860, 28010, 'tp', false, AircraftType::ENGINE_TURBOPROP, 30000000.0),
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
        int $mzfw,
        int $mlw,
        string $profile,
        bool $freighter = false,
        string $engineType = AircraftType::ENGINE_TURBOFAN,
        float $price = 0.0
    ): array {
        $profileData = self::PROFILES[$profile];

        return [
            'manufacturer' => $manufacturer,
            'name' => $name,
            'family' => $family,
            'icao_code' => $icao,
            'iata_code' => $iata,
            'category' => $category,
            'wake_category' => $wake,
            'is_freighter' => $freighter,
            'equipmenmt' => $profileData['equipment'],
            'transponder_type' => $profileData['transponder_type'],
            'pbn' => $profileData['pbn'],
            'extra' => $profileData['extra'],
            'engine_type' => $engineType,
            'engine_count' => $engineCount,
            'engine_models' => $engineModels,
            'mtow_kg' => $mtow,
            'max_range_km' => $rangeKm,
            'cruise_speed_kts' => $cruiseKts,
            'cruise_mach' => $mach,
            'service_ceiling_ft' => $ceilingFt,
            'mzfw' => $mzfw,
            'mlw' => $mlw,
            'typical_seats' => $typicalSeats,
            'max_seats' => $maxSeats,
            'max_payload_kg' => $payloadKg,
            'fuel_capacity_l' => $fuelL,
            'wingspan_m' => $wingspan,
            'length_m' => $length,
            'height_m' => $height,
            'first_flight_year' => $firstFlight,
            'is_active' => true,
            'price' => $price,
        ];
    }
}
