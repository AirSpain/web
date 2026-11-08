<?php

namespace App\vo;

interface   IValueObject
{
    public   static function isValid(string $value) : bool;

    public static function normalize(string $value) : string;

    public static function from(string $value): self;

    public function __toString() : string;

}
