<?php

namespace App\Rules;

use App\Support\Validation\IranianDigits;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class IranianMobileNumber implements ValidationRule
{
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (! is_string($value) && ! is_int($value)) {
            $fail("The {$attribute} must be a valid Iranian mobile number.");
            return;
        }

        $mobile = IranianDigits::normalize(trim((string) $value));

        if (! preg_match('/^09\d{9}$/', $mobile)) {
            $fail("The {$attribute} must start with 09 and contain 11 digits.");
        }
    }
}
