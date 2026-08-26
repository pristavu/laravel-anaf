<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Pristavu\Anaf\Support\Validate;

/**
 * Laravel validation rule for a Romanian CIF / CUI (with or without the "RO" prefix).
 */
final class Cif implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_int($value) && ! is_string($value)) {
            $fail('The :attribute must be a valid CIF.');

            return;
        }

        if (! Validate::cif($value)) {
            $fail('The :attribute must be a valid CIF.');
        }
    }
}
