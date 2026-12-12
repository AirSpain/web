<?php

namespace App\service\impl;

use App\Models\AircraftType;
use App\service\interface\ISimbriefService;
use Illuminate\Support\Facades\Http;

class SimBriefService implements ISimbriefService
{
    private const LOADER_URL = 'https://www.simbrief.com/ofp/ofp.loader.api.php';

    private const OFP_XML_URL = 'https://www.simbrief.com/ofp/flightplans/xml/%s.xml';

    public function sign(AircraftType $aircraftType, string $aircraftRegistration, string $callsign,  string $orig, string $dest, array $alternates = []): array
    {
        $orig = strtoupper(trim($orig));
        $dest = strtoupper(trim($dest));
        $type = strtoupper(trim($aircraftType->icao_code));

        $timestamp = time();
        $outputPage = preg_replace('#^http://#', '', (string) config('services.simbrief.output_page'));

        $payload = [
            'orig' => $orig,
            'dest' => $dest,
            'type' => $type,
            'timestamp' => $timestamp,
            'outputpage' => $outputPage,
            'apicode' => md5(
                config('services.simbrief.key').$orig.$dest.$type.$timestamp.$outputPage
            ),
            'units' => 'KGS',
            'reg' => $aircraftRegistration,
            'callsign' => strtoupper(trim($callsign)),
            'airline' => strtoupper(trim(substr($callsign, 0, 3))),
            'fltnum' => substr($callsign, 3),
        ];
        $alternates = array_values(array_unique(array_filter(
            array_map(fn ($icao) => strtoupper(trim((string) $icao)), $alternates)
        )));
        $alternates = array_slice(array_diff($alternates, [$orig, $dest]), 0, 2);
        if ($alternates !== []) {
            $payload['altn_count'] = count($alternates);
            foreach (array_values($alternates) as $i => $icao) {
                $payload['altn_'.($i + 1).'_id'] = $icao;
            }
        }

        $acdata = $aircraftType->toSimbriefAcdata();
        if ($acdata !== []) {
            $payload['acdata'] = json_encode($acdata, JSON_UNESCAPED_SLASHES);
        }

        return [
            'loader_url' => self::LOADER_URL,
            'ofp_id' => $this->makeOfpId($timestamp, $orig, $dest, $type),
            'fields' => $payload,
        ];
    }

    /**
     * Descarga el OFP en XML y lo devuelve como array, o null si no existe todavía.
     */
    public function fetchOfp(string $ofpId): ?array
    {
        if (! preg_match('/^[0-9]{10}_[A-Za-z0-9]{10}$/', $ofpId)) {
            return null;
        }

        $response = Http::timeout(15)->get(sprintf(self::OFP_XML_URL, $ofpId));

        if (! $response->successful()) {
            return null;
        }

        $xml = @simplexml_load_string($response->body());

        return $xml ? json_decode(json_encode($xml), true) : null;
    }

    /**
     * ID del plan: timestamp + "_" + primeros 10 caracteres del md5 (mayúsculas) de orig+dest+type.
     */
    private function makeOfpId(int $timestamp, string $orig, string $dest, string $type): string
    {
        return $timestamp.'_'.substr(strtoupper(md5($orig.$dest.$type)), 0, 10);
    }
}
