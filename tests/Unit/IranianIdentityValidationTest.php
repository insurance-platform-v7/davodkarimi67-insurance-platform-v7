<?php

namespace Tests\Unit;

use App\Rules\IranianMobileNumber;
use App\Rules\IranianNationalCode;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IranianIdentityValidationTest extends TestCase
{
    public function test_accepts_valid_iranian_national_code(): void
    {
        $this->assertValid(
            'national_code',
            '0084575948',
            new IranianNationalCode()
        );
    }

    public function test_rejects_invalid_iranian_national_code(): void
    {
        $this->assertInvalid(
            'national_code',
            '1234567890',
            new IranianNationalCode()
        );
    }

    public function test_rejects_national_code_with_wrong_check_digit(): void
    {
        $this->assertInvalid(
            'national_code',
            '0084575945',
            new IranianNationalCode()
        );
    }

    public function test_rejects_repeated_national_code_digits(): void
    {
        $this->assertInvalid(
            'national_code',
            '1111111111',
            new IranianNationalCode()
        );
    }

    public function test_accepts_persian_digits_in_national_code(): void
    {
        $this->assertValid(
            'national_code',
            "\u{06F0}\u{06F0}\u{06F8}\u{06F4}\u{06F5}\u{06F7}\u{06F5}\u{06F9}\u{06F4}\u{06F8}",
            new IranianNationalCode()
        );
    }

    public function test_accepts_arabic_digits_in_national_code(): void
    {
        $this->assertValid(
            'national_code',
            "\u{0660}\u{0660}\u{0668}\u{0664}\u{0665}\u{0667}\u{0665}\u{0669}\u{0664}\u{0668}",
            new IranianNationalCode()
        );
    }

    public function test_accepts_valid_iranian_mobile(): void
    {
        $this->assertValid(
            'mobile',
            '09123456789',
            new IranianMobileNumber()
        );
    }

    public function test_rejects_invalid_iranian_mobile(): void
    {
        $this->assertInvalid(
            'mobile',
            '08123456789',
            new IranianMobileNumber()
        );
    }

    public function test_rejects_mobile_with_wrong_length(): void
    {
        $this->assertInvalid(
            'mobile',
            '0912345678',
            new IranianMobileNumber()
        );
    }

    public function test_rejects_non_numeric_mobile(): void
    {
        $this->assertInvalid(
            'mobile',
            '09123ABC789',
            new IranianMobileNumber()
        );
    }

    private function assertValid(
        string $field,
        mixed $value,
        object $rule
    ): void {
        $validator = Validator::make(
            [$field => $value],
            [$field => [$rule]]
        );

        $this->assertTrue(
            $validator->passes(),
            $validator->errors()->toJson()
        );
    }

    private function assertInvalid(
        string $field,
        mixed $value,
        object $rule
    ): void {
        $validator = Validator::make(
            [$field => $value],
            [$field => [$rule]]
        );

        $this->assertTrue($validator->fails());
    }
}
