<?php

namespace App\Exceptions;

use App\Exceptions\CustomException;

class InvalidAircraftRegistrationException extends CustomException
{
    #[Override]
    public function __construct(string $registration)
    {
        parent::__construct("Invalid aircraft registration: '$registration'.");
        $this->fields = ['aircraft_registration' => $registration];
    }
}
