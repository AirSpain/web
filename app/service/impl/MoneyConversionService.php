<?php

namespace App\service\impl;

use App\enum\Currency;
use App\repository\interface\ICurrencyExchangeRateRepository;
use App\service\interface\IMoneyConversionService;
use InvalidArgumentException;

class MoneyConversionService implements IMoneyConversionService
{
    private ICurrencyExchangeRateRepository $currencyExchangeRateRepository;

    public function __construct(ICurrencyExchangeRateRepository $currencyExchangeRateRepository)
    {
        $this->currencyExchangeRateRepository = $currencyExchangeRateRepository;
    }

    private function checkZeroOrNullCurrency(float $ammount, string $targetCurrency): Currency
    {
        if ($ammount < 0) {
            throw new InvalidArgumentException('The ammount cannot be less than zero');
        }
        $currency = Currency::tryFrom(strtoupper(trim($targetCurrency)));

        if ($currency === null) {
            throw new InvalidArgumentException("Unsupported currency: {$targetCurrency}");
        }

        return $currency;
    }

    public function convertFromUSD(string $targetCurrency, float $ammount): float
    {
        $currency = $this->checkZeroOrNullCurrency($ammount, $targetCurrency);

        if ($currency->value === 'USD') {
            return round($ammount, 2);
        }

        $rate = $this->currencyExchangeRateRepository
            ->getCurrencyExchangeRateUSD($currency->value);

        return round($ammount * $rate, 2);
    }

    public function convertToUSD(string $targetCurrency, float $ammount): float
    {
        $currency = $this->checkZeroOrNullCurrency($ammount, $targetCurrency);
        $rate = $this->currencyExchangeRateRepository->getCurrencyExchangeRateUSD($currency->value);

        return round($ammount / $rate, 2);
    }
}
