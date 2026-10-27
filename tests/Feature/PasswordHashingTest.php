<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordHashingTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_password_is_hashed_using_argon2id_when_saved(): void
    {
        $plainPassword = 'SecurePass123!';
        $tenant = Tenant::factory()->create();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Password',
            'last_name' => 'Test',
            'mobile' => '09120000991',
            'email' => 'password-hash@example.com',
            'national_code' => '0012345691',
            'password' => $plainPassword,
            'status' => 'active',
        ]);

        $storedPassword = $user->getRawOriginal('password');

        $this->assertNotSame($plainPassword, $storedPassword);
        $this->assertTrue(Hash::check($plainPassword, $storedPassword));
        $this->assertFalse(Hash::check('WrongPassword123!', $storedPassword));
        $this->assertSame(
            'argon2id',
            password_get_info($storedPassword)['algoName']
        );
    }
}
