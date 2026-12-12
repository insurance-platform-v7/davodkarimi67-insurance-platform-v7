<?php

namespace App\Rules;

use App\Support\Validation\IranianDigits;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class IranianNationalCode implements ValidationRule
{
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        // National code is optional at the Rule level.
        // Use the required rule separately when needed.
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) && ! is_int($value)) {
            $fail("The {$attribute} must be a valid Iranian national code.");
            return;
        }

        $code = IranianDigits::normalize(trim((string) $value));

        if (! preg_match('/^[0-9]{10}$/', $code)) {
            $fail("The {$attribute} must contain exactly 10 digits.");
            return;
        }

        // Reject repeated digits such as 1111111111.
        if (preg_match('/^([0-9])\1{9}$/', $code)) {
            $fail("The {$attribute} is not a valid Iranian national code.");
            return;
        }

        $sum = 0;

        for ($i = 0; $i < 9; $i++) {
            $sum += (int) $code[$i] * (10 - $i);
        }

        $remainder = $sum % 11;

        $checkDigit = $remainder < 2
            ? $remainder
            : 11 - $remainder;

        if ((int) $code[9] !== $checkDigit) {
            $fail("The {$attribute} is not a valid Iranian national code.");
        }
    }
}
