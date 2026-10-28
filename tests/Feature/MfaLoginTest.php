<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Auth\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class MfaLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function createMfaUser(): array
    {
        $tenant = Tenant::factory()->create();
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'MFA',
            'last_name' => 'Test',
            'mobile' => '09129990001',
            'email' => 'mfa@example.com',
            'national_code' => '0099990001',
            'password' => Hash::make('password123'),
            'status' => 'active',
            'two_factor_secret' => $secret,
            'two_factor_enabled_at' => now(),
        ]);

        return [$tenant, $user, $secret, $totp];
    }

    private function createSensitiveUser(): array
    {
        $tenant = Tenant::factory()->create();

        $role = Role::create([
            'tenant_id' => $tenant->id,
            'name' => 'Administrator',
            'code' => 'admin',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'first_name' => 'Sensitive',
            'last_name' => 'User',
            'mobile' => '09129990002',
            'email' => 'sensitive@example.com',
            'national_code' => '0099990002',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        return [$tenant, $user];
    }

    private function invalidCodeFor(
        string $secret,
        TotpService $totp,
    ): string {
        for ($candidate = 0; $candidate < 1_000_000; $candidate++) {
            $code = str_pad(
                (string) $candidate,
                6,
                '0',
                STR_PAD_LEFT,
            );

            if (! $totp->verify($secret, $code)) {
                return $code;
            }
        }

        throw new \RuntimeException(
            'Unable to generate an invalid TOTP code.'
        );
    }

    public function test_sensitive_user_without_mfa_must_enroll_before_receiving_token(): void
    {
        [$tenant, $user] = $this->createSensitiveUser();

        $response = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('mfa_setup_required', true)
            ->assertJsonStructure([
                'challenge_token',
                'expires_in',
                'secret',
                'provisioning_uri',
            ])
            ->assertJsonMissingPath('token');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);

        $freshUser = $user->fresh();

        $this->assertNull($freshUser->two_factor_enabled_at);
        $this->assertNotEmpty($freshUser->two_factor_pending_secret);
    }

    public function test_valid_enrollment_code_enables_mfa_and_issues_token(): void
    {
        [$tenant, $user] = $this->createSensitiveUser();
        $totp = app(TotpService::class);

        $setup = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

        $setup
            ->assertOk()
            ->assertJsonPath('mfa_setup_required', true);

        $secret = (string) $setup->json('secret');
        $code = $totp->codeAt($secret, time());

        $response = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/mfa/enroll/confirm', [
                'challenge_token' => $setup->json('challenge_token'),
                'code' => $code,
            ]);

        $response
            ->assertOk()
            ->assertJsonStructure(['user', 'token']);

        $this->assertNotEmpty($response->json('token'));

        $freshUser = $user->fresh();

        $this->assertNotNull($freshUser->two_factor_enabled_at);
        $this->assertSame($secret, $freshUser->two_factor_secret);
        $this->assertNull($freshUser->two_factor_pending_secret);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    }

    public function test_invalid_enrollment_code_does_not_enable_mfa_or_issue_token(): void
    {
        [$tenant, $user] = $this->createSensitiveUser();
        $totp = app(TotpService::class);

        $setup = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

        $setup
            ->assertOk()
            ->assertJsonPath('mfa_setup_required', true);

        $secret = (string) $setup->json('secret');

        $response = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/mfa/enroll/confirm', [
                'challenge_token' => $setup->json('challenge_token'),
                'code' => $this->invalidCodeFor($secret, $totp),
            ]);

        $response->assertUnauthorized();

        $freshUser = $user->fresh();

        $this->assertNull($freshUser->two_factor_enabled_at);
        $this->assertNull($freshUser->two_factor_secret);
        $this->assertNotEmpty($freshUser->two_factor_pending_secret);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    }

    public function test_mfa_login_does_not_issue_token_before_verification(): void
    {
        [$tenant, $user] = $this->createMfaUser();

        $response = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('mfa_required', true)
            ->assertJsonStructure([
                'challenge_token',
                'expires_in',
            ])
            ->assertJsonMissingPath('token');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    }

    public function test_valid_mfa_code_issues_token(): void
    {
        [$tenant, $user, $secret, $totp] = $this->createMfaUser();

        $login = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

        $login
            ->assertOk()
            ->assertJsonPath('mfa_required', true);

        $response = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/mfa/verify', [
                'challenge_token' => $login->json('challenge_token'),
                'code' => $totp->codeAt($secret, time()),
            ]);

        $response
            ->assertOk()
            ->assertJsonStructure(['user', 'token']);

        $this->assertNotEmpty($response->json('token'));

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    }

    public function test_invalid_mfa_code_does_not_issue_token(): void
    {
        [$tenant, $user, $secret, $totp] = $this->createMfaUser();

        $login = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/login', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

        $login
            ->assertOk()
            ->assertJsonPath('mfa_required', true);

        $response = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/auth/mfa/verify', [
                'challenge_token' => $login->json('challenge_token'),
                'code' => $this->invalidCodeFor($secret, $totp),
            ]);

        $response->assertUnauthorized();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
        ]);
    }
}
