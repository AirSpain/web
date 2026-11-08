<?php

namespace App\vo;

use App\Exceptions\InvalidAircraftRegistrationException;

class AircraftRegistration implements IValueObject
{
    public const REGEX_PATTERN = '/^[A-Z]{2}-[A-Z]{3}$/';

    private function __construct(public readonly string $value) {}

    public static function isValid(string $value): bool
    {
        return preg_match(self::REGEX_PATTERN, self::normalize($value)) === 1;
    }

    public static function normalize(string $value): string
    {
        return strtoupper(trim($value));
    }

    public static function from(string $value): IValueObject
    {
        $value = self::normalize($value);
        if (! self::isValid($value)) {
            throw new InvalidAircraftRegistrationException($value);
        }
        return new self($value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
