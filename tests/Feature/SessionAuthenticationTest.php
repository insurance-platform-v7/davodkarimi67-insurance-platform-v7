<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_stateful_login_uses_session_without_creating_token(): void
    {
        $tenant = Tenant::factory()->create();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Session',
            'last_name' => 'User',
            'mobile' => '09120000011',
            'email' => 'session@example.com',
            'national_code' => '0012345691',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $response = $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->withHeader('Origin', 'http://localhost:3000')
            ->withHeader('Referer', 'http://localhost:3000/login')
            ->postJson('/api/v1/auth/login', [
                'email' => 'session@example.com',
                'password' => 'password123',
            ]);

        $response
            ->assertOk()
            ->assertJsonMissingPath('token')
            ->assertJsonPath('user.id', $user->id);

        $response->assertCookie('laravel-session');

        $cookie = $response->getCookie('laravel-session', false);

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_session_user_can_access_me_without_bearer_token(): void
    {
        $tenant = Tenant::factory()->create();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Session',
            'last_name' => 'Me',
            'mobile' => '09120000012',
            'email' => 'session-me@example.com',
            'national_code' => '0012345692',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $this
            ->actingAs($user, 'web')
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_session_logout_invalidates_authentication(): void
    {
        $tenant = Tenant::factory()->create();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Session',
            'last_name' => 'Logout',
            'mobile' => '09120000013',
            'email' => 'session-logout@example.com',
            'national_code' => '0012345693',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $this
            ->actingAs($user, 'web')
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->withHeader('Origin', 'http://localhost:3000')
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        Auth::forgetGuards();

        $this
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }
}
