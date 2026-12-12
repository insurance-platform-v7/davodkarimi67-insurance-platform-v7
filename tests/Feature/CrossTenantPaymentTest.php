<?php

namespace Tests\Feature;

use App\Models\Policy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrossTenantPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_b_cannot_create_payment_for_tenant_a_policy(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        app()->instance('tenant', $tenantA);

        $policy = Policy::factory()->create([
            'tenant_id' => $tenantA->id,
        ]);

        $user = User::create([
            'tenant_id' => $tenantB->id,
            'first_name' => 'Tenant',
            'last_name' => 'B',
            'mobile' => '09120000985',
            'email' => 'tenant-b-payment@example.test',
            'password' => 'Password123!',
            'status' => 'active',
        ]);

        $token = $user->createToken('cross-tenant-payment')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Tenant-ID' => (string) $tenantB->id,
        ])->postJson('/api/v1/payments/create', [
            'policy_id' => $policy->id,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('policy_id');

        $this->assertDatabaseMissing('payments', [
            'policy_id' => $policy->id,
            'tenant_id' => $tenantB->id,
        ]);
    }
}
