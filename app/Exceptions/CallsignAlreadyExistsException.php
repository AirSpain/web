<?php

namespace App\Exceptions;

class CallsignAlreadyExistsException extends CustomException
{
    #[Override]
    public function __construct(string $callsign)
    {
        parent::__construct("There is already an airline with callsign: {$callsign}");
        $this->fields = ['callsign' => $callsign];
    }
}
