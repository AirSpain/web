<?php

namespace App\Exceptions;

use App\Exceptions\CustomException;

class NotEnoughMoney extends CustomException
{
    public function __construct(float $money)
    {
        parent::__construct("Not enough money '$money'.");
        $this->fields = ['money' => $money];
    }
}
