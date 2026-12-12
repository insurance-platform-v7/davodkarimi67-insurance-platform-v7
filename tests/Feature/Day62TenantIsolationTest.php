<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Day62TenantIsolationTest extends TestCase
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
            'email' => 'day62-tenant-test@example.test',
            'password' => 'Password123!',
            'status' => 'active',
        ]);

        $headers = [
            'Authorization' => 'Bearer '.$user->createToken('day62-tenant-test')->plainTextToken,
        ];

        if ($tenantId !== null) {
            $headers['X-Tenant-ID'] = $tenantId;
        }

        return $headers;
    }

    public function test_request_without_tenant_header_is_rejected(): void
    {
        $this->withHeaders($this->authenticatedHeaders())
            ->postJson('/api/v1/quotes')
            ->assertStatus(400)
            ->assertJson([
                'message' => 'X-Tenant-ID header is required.',
            ]);
    }

    public function test_request_with_invalid_tenant_header_is_rejected(): void
    {
        $this->withHeaders($this->authenticatedHeaders('abc'))
            ->postJson('/api/v1/quotes')
            ->assertStatus(400)
            ->assertJson([
                'message' => 'Invalid X-Tenant-ID header.',
            ]);
    }

    public function test_request_with_unknown_tenant_is_rejected(): void
    {
        $this->withHeaders($this->authenticatedHeaders('999999'))
            ->postJson('/api/v1/quotes')
            ->assertStatus(404)
            ->assertJson([
                'message' => 'Tenant not found.',
            ]);
    }
}
