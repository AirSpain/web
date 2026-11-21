<?php

namespace App\Exceptions;

use Override;

class InvalidAirportIcaoException extends CustomException
{
    #[Override]
    public function __construct(string $icao)
    {
        parent::__construct("Invalid airport icao '$icao'.");
        $this->fields = ['airport_icao' => $icao];
    }
}
