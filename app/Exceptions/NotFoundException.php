<?php

namespace App\Exceptions;

use App\Exceptions\CustomException;

class NotFoundException extends CustomException
{
    #[Override]
    public function __construct(string $item, array $fields)
    {
        $firstKey = array_key_first($fields);
        $firstValue = array_first($fields);
        parent::__construct("There {$item} with {$firstKey}: {$firstValue} does not exist.");
        $this->fields = $fields;
    }
}
