<?php

declare(strict_types=1);

namespace App\Services\Audit;

class AuditPayloadSanitizer
{
    private const SENSITIVE_PATTERN =
        '/password|secret|token|national.?code|birth.?date|email|mobile|phone|address|authorization|card|iban|account|cvv|pin/i';

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function sanitize(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (preg_match(self::SENSITIVE_PATTERN, $key) === 1) {
                $payload[$key] = '[REDACTED]';
                continue;
            }

            $payload[$key] = self::sanitizeValue($value);
        }

        return $payload;
    }

    private static function sanitizeValue(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $nestedValue) {
            if (
                is_string($key) &&
                preg_match(self::SENSITIVE_PATTERN, $key) === 1
            ) {
                $value[$key] = '[REDACTED]';
                continue;
            }

            $value[$key] = self::sanitizeValue($nestedValue);
        }

        return $value;
    }
}
