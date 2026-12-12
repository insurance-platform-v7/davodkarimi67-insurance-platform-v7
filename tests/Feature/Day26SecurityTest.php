<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Day26SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_api_routes_require_authentication(): void
    {
        $tenant = Tenant::factory()->create();

        $this->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->postJson('/api/v1/quotes', [])
            ->assertUnauthorized();

        $this->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->getJson('/api/v1/reinsurance/report')
            ->assertUnauthorized();
    }

    public function test_authentication_routes_are_limited_to_five_requests_per_minute(): void
    {
        $tenant = Tenant::factory()->create();
        $headers = ['X-Tenant-ID' => (string) $tenant->id];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withHeaders($headers)
                ->postJson('/api/v1/auth/login', [
                    'email' => 'missing@example.test',
                    'password' => 'not-a-valid-password',
                ])
                ->assertUnauthorized();
        }

        $this->withHeaders($headers)
            ->postJson('/api/v1/auth/login', [
                'email' => 'missing@example.test',
                'password' => 'not-a-valid-password',
            ])
            ->assertTooManyRequests();
    }

    public function test_authenticated_standard_api_is_limited_to_one_hundred_requests_per_minute(): void
    {
        $tenant = Tenant::factory()->create();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Rate',
            'last_name' => 'Limit',
            'mobile' => '09120000991',
            'email' => 'rate-limit@example.test',
            'password' => 'Password123!',
            'status' => 'active',
        ]);

        $token = $user->createToken('rate-limit-test')->plainTextToken;

        $headers = [
            'X-Tenant-ID' => (string) $tenant->id,
            'Authorization' => 'Bearer '.$token,
        ];

        for ($attempt = 1; $attempt <= 100; $attempt++) {
            $response = $this->withHeaders($headers)
                ->getJson('/api/v1/reinsurance/report');

            $this->assertNotSame(
                429,
                $response->status(),
                "Unexpected rate limit at request {$attempt}."
            );
        }

        $this->withHeaders($headers)
            ->getJson('/api/v1/reinsurance/report')
            ->assertTooManyRequests();
    }

    public function test_security_headers_are_present_on_http_responses(): void
    {
        $response = $this->getJson('/api/health/live');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );
        $response->assertHeader(
            'Content-Security-Policy',
            "default-src 'self'; frame-ancestors 'none'; base-uri 'self';"
        );
        $response->assertHeader(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=()'
        );
        $response->assertHeaderMissing('Strict-Transport-Security');
    }
}