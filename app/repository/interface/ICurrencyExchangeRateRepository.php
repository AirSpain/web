<?php

namespace App\repository\interface;

interface ICurrencyExchangeRateRepository
{
    public function getCurrencyExchangeRateUSD(string $targetCurrency) : float;
}
