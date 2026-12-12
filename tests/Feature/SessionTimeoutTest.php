<?php


declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\SessionTimeoutMiddleware;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionTimeoutTest extends TestCase
{
    use RefreshDatabase;

    private function createSessionUser(): array
    {
        $tenant = Tenant::factory()->create();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Timeout',
            'last_name' => 'User',
            'mobile' => '09120000021',
            'email' => 'timeout@example.com',
            'national_code' => '0012345621',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);

        return [$tenant, $user];
    }

    public function test_session_expires_after_idle_timeout(): void
    {
        [$tenant, $user] = $this->createSessionUser();

        $this->actingAs($user, 'web')
            ->withSession([
                'auth_session_started_at' => now()->subMinutes(40)->timestamp,
                'auth_session_last_activity_at' => now()->subMinutes(31)->timestamp,
            ])
            ->withHeader('X-Tenant-ID', (string)$tenant->id)
            ->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'SESSION_EXPIRED');
    }

    public function test_session_expires_after_absolute_timeout(): void
    {
        [$tenant, $user] = $this->createSessionUser();

        $this->actingAs($user, 'web')
            ->withSession([
                'auth_session_started_at' => now()->subHours(9)->timestamp,
                'auth_session_last_activity_at' => now()->subMinutes(1)->timestamp,
            ])
            ->withHeader('X-Tenant-ID', (string)$tenant->id)
            ->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'SESSION_EXPIRED');
    }

    public function test_session_is_valid_before_timeout(): void
    {
        [$tenant, $user] = $this->createSessionUser();

        $this->actingAs($user, 'web')
            ->withSession([
                'auth_session_started_at' => now()->subHours(1)->timestamp,
                'auth_session_last_activity_at' => now()->subMinutes(2)->timestamp,
            ])
            ->withHeader('X-Tenant-ID', (string)$tenant->id)
            ->withHeader('Origin', 'http://localhost:3000')
            ->getJson('/api/v1/auth/me')
            ->assertOk();
    }
}
