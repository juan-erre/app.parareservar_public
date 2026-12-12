<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Support\EntityData;

class SpanishTaxId implements ValidationRule
{
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail,
    ): void {
        if (! is_string($value) || ! EntityData::isValidTaxId($value)) {
            $fail('Introduce un NIF, NIE o CIF español válido.');
        }
    }
}
