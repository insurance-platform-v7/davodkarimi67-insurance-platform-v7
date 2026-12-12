<?php

namespace Tests\Feature;

use App\Models\Policy;
use App\Models\ReinsuranceAllocation;
use App\Models\ReinsuranceContract;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReinsuranceReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_tenant_can_access_reinsurance_report(): void
    {
        $tenant = Tenant::factory()->create();
        $user = $this->createTenantUser($tenant);

        $this->actingAs($user, 'sanctum')
            ->withHeader('X-Tenant-ID', (string) $tenant->id)
            ->getJson('/api/v1/reinsurance/report')
            ->assertOk()
            ->assertHeader('X-API-Version', 'v1')
            ->assertJsonStructure([
                'count',
                'total_premium',
                'total_retention',
                'total_ceded',
                'total_reinsurer_share',
            ]);
    }

    public function test_reinsurance_report_is_isolated_between_tenants(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $userA = $this->createTenantUser($tenantA);

        $this->createAllocationForTenant($tenantA, [
            'premium' => 100000,
            'retention' => 80000,
            'ceded_amount' => 20000,
            'reinsurer_share' => 20000,
        ]);

        $this->createAllocationForTenant($tenantB, [
            'premium' => 300000,
            'retention' => 240000,
            'ceded_amount' => 60000,
            'reinsurer_share' => 60000,
        ]);

        $this->actingAs($userA, 'sanctum')
            ->withHeader('X-Tenant-ID', (string) $tenantA->id)
            ->getJson('/api/v1/reinsurance/report')
            ->assertOk()
            ->assertJson([
                'count' => 1,
                'total_premium' => 100000,
                'total_retention' => 80000,
                'total_ceded' => 20000,
                'total_reinsurer_share' => 20000,
            ]);
    }

    public function test_authenticated_user_cannot_access_report_using_another_tenant_header(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $userA = $this->createTenantUser($tenantA);

        $this->actingAs($userA, 'sanctum')
            ->withHeader('X-Tenant-ID', (string) $tenantB->id)
            ->getJson('/api/v1/reinsurance/report')
            ->assertForbidden();
    }

    private function createTenantUser(Tenant $tenant): User
    {
        return User::create([
            'tenant_id' => $tenant->id,
            'first_name' => 'Tenant',
            'last_name' => 'User',
            'mobile' => '09120000001',
            'email' => 'tenant-'.$tenant->id.'@example.com',
            'national_code' => str_pad(
                (string) $tenant->id,
                10,
                '0',
                STR_PAD_LEFT
            ),
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);
    }

    private function createAllocationForTenant(
        Tenant $tenant,
        array $amounts
    ): void {
        app()->instance('tenant', $tenant);

        $policy = Policy::factory()->create([
            'tenant_id' => $tenant->id,
        ]);

        $contract = ReinsuranceContract::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Contract '.$tenant->id,
            'type' => 'quota_share',
            'retention_limit' => 500000,
            'cession_rate' => 20,
            'active' => true,
        ]);

        ReinsuranceAllocation::query()->create([
            'tenant_id' => $tenant->id,
            'policy_id' => $policy->id,
            'reinsurance_contract_id' => $contract->id,
            ...$amounts,
        ]);
    }
}
