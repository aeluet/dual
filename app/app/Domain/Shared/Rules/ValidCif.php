<?php

namespace App\Domain\Shared\Rules;

use App\Domain\Shared\Normalizers\Cif;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** RF-ALT-03: CIF, or NIF/NIE for natural persons. */
final class ValidCif implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Cif::isValid($value)) {
            $fail('validation.cif')->translate();
        }
    }
}
