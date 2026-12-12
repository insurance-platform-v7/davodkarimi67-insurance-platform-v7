<?php

declare(strict_types=1);

namespace App\Services\Import\Transformers;

use App\Services\Import\Contracts\ImportTransformer;
use App\Support\Validation\IranianDigits;

final class CustomerImportTransformer implements ImportTransformer
{
    public function transform(array $record): array
    {
        $firstName = $this->stringValue($record['first_name'] ?? null);
        $lastName = $this->stringValue($record['last_name'] ?? null);

        $mobile = IranianDigits::normalize(
            $this->stringValue($record['mobile'] ?? null)
        );

        $nationalCode = $this->stringValue($record['national_code'] ?? null);
        $email = $this->stringValue($record['email'] ?? null);
        $birthDate = $this->stringValue($record['birth_date'] ?? null);
        $status = $this->stringValue($record['status'] ?? null);

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'mobile' => $mobile,
            'email' => $email !== '' ? $email : null,
            'national_code' => $nationalCode !== ''
                ? IranianDigits::normalize($nationalCode)
                : null,
            'birth_date' => $birthDate !== '' ? $birthDate : null,
            'status' => $status !== '' ? $status : 'active',
        ];
    }
    private function stringValue(mixed $value): string
    {
        if (is_string($value)) {
            return trim($value);
        }

        if (is_int($value) || is_float($value) || is_bool($value)) {
            return trim((string) $value);
        }

        return '';
    }
}
