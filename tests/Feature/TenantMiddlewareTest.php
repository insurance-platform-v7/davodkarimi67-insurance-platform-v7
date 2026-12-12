<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private function authenticatedHeaders(?string $tenantId = null): array
    {
        $tenant = Tenant::factory()->create();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Tenant',
            'last_name' => 'Test',
            'mobile' => '09120000991',
            'email' => 'tenant-test@example.test',
            'password' => 'Password123!',
            'status' => 'active',
        ]);

        $headers = [
            'Authorization' => 'Bearer '.$user->createToken('tenant-test')->plainTextToken,
        ];

        if ($tenantId !== null) {
            $headers['X-Tenant-ID'] = $tenantId;
        }

        return [$tenant, $headers];
    }

    public function test_tenant_header_is_required(): void
    {
        [, $headers] = $this->authenticatedHeaders();

        $this->withHeaders($headers)
            ->getJson('/api/v1/reinsurance/report')
            ->assertStatus(400)
            ->assertJson([
                'message' => 'X-Tenant-ID header is required.',
            ]);
    }

    public function test_tenant_header_must_be_valid_integer(): void
    {
        [, $headers] = $this->authenticatedHeaders('invalid');

        $this->withHeaders($headers)
            ->getJson('/api/v1/reinsurance/report')
            ->assertStatus(400)
            ->assertJson([
                'message' => 'Invalid X-Tenant-ID header.',
            ]);
    }

    public function test_tenant_must_exist(): void
    {
        [, $headers] = $this->authenticatedHeaders('999999');

        $this->withHeaders($headers)
            ->getJson('/api/v1/reinsurance/report')
            ->assertStatus(404)
            ->assertJson([
                'message' => 'Tenant not found.',
            ]);
    }

    public function test_valid_tenant_header_allows_request(): void
    {
        $tenant = Tenant::factory()->create();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Tenant',
            'last_name' => 'Test',
            'mobile' => '09120000992',
            'email' => 'tenant-valid@example.test',
            'password' => 'Password123!',
            'status' => 'active',
        ]);

        $this->withHeaders([
            'Authorization' => 'Bearer '.$user->createToken('tenant-valid-test')->plainTextToken,
            'X-Tenant-ID' => (string) $tenant->id,
        ])->getJson('/api/v1/reinsurance/report')
            ->assertStatus(200);
    }




    public function test_authenticated_user_cannot_send_another_tenant_header(): void
    {
        [$tenantA, $headers] = $this->authenticatedHeaders();

        $tenantB = Tenant::factory()->create();

        $this->withHeaders([
            ...$headers,
            'X-Tenant-ID' => (string) $tenantB->id,
        ])
            ->getJson('/api/v1/reinsurance/report')
            ->assertUnauthorized();
    }
}
