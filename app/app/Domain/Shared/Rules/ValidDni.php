<?php

namespace App\Domain\Shared\Rules;

use App\Domain\Shared\Normalizers\Dni;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** RF-ALT-03: DNI/NIE with control letter. */
final class ValidDni implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Dni::isValid($value)) {
            $fail('validation.dni')->translate();
        }
    }
}
