<?php

namespace App\Exceptions;

class AlreadyExistsException extends CustomException
{
    #[Override]
    public function __construct(string $item, array $fields)
    {
        $firstKey = array_key_first($fields);
        $firstValue = array_first($fields);
        parent::__construct("There is already an {$item} with {$firstKey}: {$firstValue}");
        $this->fields = $fields;
    }
}
