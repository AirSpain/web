<?php

namespace App\Exceptions;

use Exception;

class CustomException extends Exception
{
    protected array  $fields;

    protected bool $withData = false;

    public function __construct($message = "", $code = 0, Exception $previous = null) {
        parent::__construct($message, $code, $previous);
    }


    public function getFields() : array {

        $res = [
            array_key_first($this->fields) => $this->message
        ];
        if($this->withData) {
            $res = [
                ...$res,
                'data' => $this->fields
            ];
        }
        return $res;

    }
}
