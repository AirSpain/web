<?php

namespace App\service\interface;

interface IMoneyConversionService
{
    public function convertFromUSD(string $currency, float $ammount);
}
