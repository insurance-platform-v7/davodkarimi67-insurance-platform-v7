<?php


namespace Tests\Feature;

use App\Enums\PolicyStatus;
use App\Models\Policy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrossTenantIssuanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_b_cannot_issue_tenant_a_policy(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        // Create the policy under Tenant A context.
        app()->instance('tenant', $tenantA);

        $policy = Policy::factory()->create([
            'tenant_id' => $tenantA->id,
            'status' => PolicyStatus::PAID,
        ]);

        // Create authenticated user belonging to Tenant B.
        $user = User::create([
            'tenant_id' => $tenantB->id,
            'first_name' => 'Tenant',
            'last_name' => 'B',
            'mobile' => '09120000987',
            'email' => 'tenant-b-issuance@example.test',
            'password' => 'Password123!',
            'status' => 'active',
        ]);

        $token = $user->createToken('cross-tenant-test')->plainTextToken;

        $response = $this
            ->withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'X-Tenant-ID' => (string)$tenantB->id,
            ])
            ->postJson('/api/v1/issuance/' . $policy->id);

        // Tenant B must not be able to access Tenant A's policy.
        $response->assertStatus(404);

        // The policy must remain unchanged.
        $this->assertDatabaseHas('policies', [
            'id' => $policy->id,
            'tenant_id' => $tenantA->id,
            'status' => PolicyStatus::PAID->value,
        ]);

// Cross-tenant request must not create an issuance audit log.
        $this->assertDatabaseMissing('policy_audit_logs', [
            'entity_type' => 'policy',
            'entity_id' => $policy->id,
            'action' => 'issued',
        ]);


    }
    public function test_tenant_a_can_issue_own_paid_policy(): void
    {
        $tenant = Tenant::factory()->create();

        app()->instance('tenant', $tenant);

        $policy = Policy::factory()->create([
            'tenant_id' => $tenant->id,
            'status' => PolicyStatus::PAID,
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Tenant',
            'last_name' => 'A',
            'mobile' => '09120000986',
            'email' => 'tenant-a-issuance@example.test',
            'password' => 'Password123!',
            'status' => 'active',
        ]);

        $token = $user->createToken('tenant-a-issuance')->plainTextToken;

        $response = $this
            ->withHeaders([
                'Authorization' => 'Bearer '.$token,
                'X-Tenant-ID' => (string) $tenant->id,
            ])
            ->postJson('/api/v1/issuance/'.$policy->id);

        $response->assertOk();

        $this->assertDatabaseHas('policies', [
            'id' => $policy->id,
            'tenant_id' => $tenant->id,
            'status' => PolicyStatus::ISSUED->value,
        ]);

        $this->assertDatabaseHas('policy_audit_logs', [
            'entity_type' => 'policy',
            'entity_id' => $policy->id,
            'action' => 'issued',
        ]);
    }

}
