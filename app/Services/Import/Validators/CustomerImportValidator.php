<?php

declare(strict_types=1);

namespace App\Services\Import\Validators;

use App\Models\Customer;
use App\Rules\IranianMobileNumber;
use App\Rules\IranianNationalCode;
use App\Services\Import\Contracts\ImportValidator;
use Illuminate\Support\Facades\Validator;

final class CustomerImportValidator implements ImportValidator
{
    /**
     * @param array<string, mixed> $record
     * @return list<string>
     */
    public function validate(array $record): array
    {
        foreach ([
                     'email',
                     'national_code',
                     'birth_date',
                     'status',
                 ] as $field) {
            if (
                array_key_exists($field, $record) &&
                is_string($record[$field]) &&
                trim($record[$field]) === ''
            ) {
                $record[$field] = null;
            }
        }

        $validator = Validator::make($record, [
            'first_name' => [
                'required',
                'string',
                'max:255',
            ],
            'last_name' => [
                'required',
                'string',
                'max:255',
            ],
            'mobile' => [
                'required',
                new IranianMobileNumber(),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
            ],
            'national_code' => [
                'nullable',
                new IranianNationalCode(),
            ],
            'birth_date' => [
                'nullable',
                'date',
            ],
            'status' => [
                'nullable',
                'string',
                'max:50',
            ],
        ]);

        $errors = array_values($validator->errors()->all());

        if ($errors !== []) {
            return $errors;
        }

        $duplicate = Customer::query()
            ->where(function ($query) use ($record): void {
                $query->where('mobile', $record['mobile']);

                if (! empty($record['national_code'])) {
                    $query->orWhere(
                        'national_code',
                        $record['national_code']
                    );
                }
            })
            ->exists();

        if ($duplicate) {
            $errors[] = 'A customer with this mobile number or national code already exists.';
        }

        return $errors;
    }
}
