<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (! is_string($value)) {
            $fail('The password must be a string.');

            return;
        }

        if (strlen($value) < 12) {
            $fail('The password must be at least 12 characters.');
        }

        if (! preg_match('/[a-z]/', $value)) {
            $fail('The password must contain a lowercase letter.');
        }

        if (! preg_match('/[A-Z]/', $value)) {
            $fail('The password must contain an uppercase letter.');
        }

        if (! preg_match('/[0-9]/', $value)) {
            $fail('The password must contain a number.');
        }

        if (! preg_match('/[^a-zA-Z0-9]/', $value)) {
            $fail('The password must contain a symbol.');
        }
    }
}