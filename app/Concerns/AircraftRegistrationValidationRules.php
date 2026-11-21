<?php

namespace App\Concerns;

use App\vo\AircraftRegistration;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AircraftRegistrationValidationRules implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! AircraftRegistration::isValid($value)) {
            $fail('The :attribute must follow the format XX-XXX.');
        }
    }
}
