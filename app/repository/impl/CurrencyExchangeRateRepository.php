<?php

namespace App\repository\impl;

use App\repository\interface\ICurrencyExchangeRateRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class CurrencyExchangeRateRepository implements ICurrencyExchangeRateRepository
{
    private const CACHE_KEY = 'exchange_rates:USD';

    private const LOCK_KEY = 'lock:exchange_rates:USD';

    private const CACHE_TTL = 3600; // 1 hora

    public function getCurrencyExchangeRateUSD(string $targetCurrency): float
    {
        $targetCurrency = strtoupper(trim($targetCurrency));

        if (! preg_match('/^[A-Z]{3}$/', $targetCurrency)) {
            throw new InvalidArgumentException("Código de moneda inválido: {$targetCurrency}");
        }

        $rates = $this->getRates();

        if (! isset($rates[$targetCurrency])) {
            throw new InvalidArgumentException("Moneda no soportada: {$targetCurrency}");
        }

        return (float) $rates[$targetCurrency];
    }

    /**
     * Devuelve el mapa completo de tasas (base USD), desde caché si existe.
     * Solo un proceso regenera la caché; el resto espera y la lee.
     */
    private function getRates(): array
    {
        $rates = Cache::get(self::CACHE_KEY);

        if ($rates !== null) {
            return $rates;
        }

        return Cache::lock(self::LOCK_KEY, 10)->block(5, function () {
            // Doble comprobación: otro proceso pudo rellenarla mientras esperábamos el lock
            return Cache::get(self::CACHE_KEY) ?? $this->fetchAndStore();
        });
    }

    private function fetchAndStore(): array
    {
        $apiKey = config('services.exchangerate.key');

        if (empty($apiKey)) {
            throw new RuntimeException('Falta configurar services.exchangerate.key');
        }

        $response = Http::baseUrl(config('services.exchangerate.base_url'))
            ->timeout(5)
            ->retry(3, 200)
            ->throw()
            ->get("/{$apiKey}/latest/USD");

        $data = $response->json();

        if (($data['result'] ?? null) !== 'success' || empty($data['conversion_rates'])) {
            throw new RuntimeException('Respuesta inválida de exchangerate-api');
        }

        Cache::put(self::CACHE_KEY, $data['conversion_rates'], self::CACHE_TTL);

        return $data['conversion_rates'];
    }
}
