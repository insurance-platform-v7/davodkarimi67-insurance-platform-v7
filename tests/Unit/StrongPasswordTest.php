<?php

namespace Tests\Unit;

use App\Rules\StrongPassword;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StrongPasswordTest extends TestCase
{
    public function test_accepts_a_strong_password(): void
    {
        $validator = Validator::make(
            ['password' => 'SecurePass123!'],
            ['password' => [new StrongPassword()]]
        );

        $this->assertTrue($validator->passes());
    }

    #[DataProvider('invalidPasswords')]
    public function test_rejects_passwords_that_do_not_meet_policy(
        string $password
    ): void {
        $validator = Validator::make(
            ['password' => $password],
            ['password' => [new StrongPassword()]]
        );

        $this->assertTrue($validator->fails());
    }

    public static function invalidPasswords(): array
    {
        return [
            'too short' => ['Ab1!short'],
            'missing uppercase' => ['securepassword123!'],
            'missing lowercase' => ['SECUREPASSWORD123!'],
            'missing number' => ['SecurePassword!'],
            'missing symbol' => ['SecurePassword123'],
        ];
    }
}
