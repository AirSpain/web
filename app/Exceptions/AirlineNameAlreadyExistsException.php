<?php

namespace App\Exceptions;

class AirlineNameAlreadyExistsException extends CustomException
{
    #[Override]
    public function __construct(string $name)
    {
        parent::__construct("There is already an airline with name: {$name}");
        $this->fields = ['name' => $name];
    }
}
